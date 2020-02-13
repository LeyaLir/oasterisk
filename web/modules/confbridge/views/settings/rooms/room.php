<?php

namespace confbridge;

class PersistentRoomSettings extends \core\ViewModule {

  public static function getValue(&$array, $key, $default) {
    if(isset($array[$key])) return $array[$key];
    return $default;
  }

  public static function setValue(&$array, $key, $value) {
    if(isset($array[$key])&&($value==="")) unset($array[$key]);
    if($value!=='') $array[$key] = $value;
    if(count($array)==0) return false;
    return true;
  }

  public static function setSectionValue(&$array, $section, $key, $value) {
    if(isset($array[$section])) {
      if(!self::setValue($array[$section],$key,$value)&&(count($array[$section])==0)) unset($array[$section]);
    }
  }

  public static function getLocation() {
    return 'settings/rooms/room';
  }

  public static function getMenu() {
    return array('Постоянные комнаты', 1, "oi oi-project");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-confbridge');
    return $result;
  }

  private static function orderroom($a, $b) {
    return strcmp($a,$b);
  }

  public static function getZoneInfo() {
    $result = array();
    $result['zoneClass'] = 'confbridge_room';
    $result['getObjects'] = function () {
                              $rooms = array();
                              $confmodule = new \confbridge\ConfbridgeModule();
                              if($confmodule) {
                                $rooms=$confmodule->getRooms();
                              }
                              usort($rooms, array(__CLASS__, "orderroom"));
                              foreach($rooms as $roomkey => $room) {
                                $rooms[$roomkey]=array('id' => $room, 'text' => $room);
                              }
                              return $rooms;
                            };
    return $result;
  }

  public static function getObjects() {
    $getObjects = self::getZoneInfo()['getObjects'];
    return $getObjects();
  }

  public function json() {
    global $permissions;
    $zonesmodule=getModuleByClass('core\SecZones');
    if($zonesmodule) $zonesmodule->getCurrentSeczones();
    $result = array();
    switch($_GET['json']) {
      case "persistent-rooms": {
        $rooms=self::getObjects();
        foreach($rooms as $room) {
          if(self::checkEffectivePriv('confbridge_room', $room['id'], 'settings_reader')) $result['rooms'][]=$room;
        }
      } break;
      case "persistent-room": {
        $confmodule = new \confbridge\ConfbridgeModule();
        if(($confmodule)&&isset($_GET['id'])&&self::checkEffectivePriv('confbridge_room', $_GET['id'], 'settings_reader')) { 
          $reader = new \IniReader();
          $confbridgecfg = $reader->readFile('/etc/asterisk/confbridge.conf');
          $result=$confmodule->getPersistentRoom($_GET['id']);
          foreach($result['users'] as $userkey => $user) {
            $result['users'][$userkey]['admin'] = false;
            $result['users'][$userkey]['marked'] = false;
            $result['users'][$userkey]['waitmarked'] = false;
            $result['users'][$userkey]['endmarked'] = false;
            $result['users'][$userkey]['muted'] = false;
            if(isset($confbridgecfg[$user['profile']])) {
              $profile = $confbridgecfg[$user['profile']];
              $result['users'][$userkey]['admin'] = isset($profile['admin'])?($profile['admin']=='yes'):false;
              $result['users'][$userkey]['marked'] = isset($profile['marked'])?($profile['marked']=='yes'):false;
              $result['users'][$userkey]['waitmarked'] = isset($profile['wait_marked'])?($profile['wait_marked']=='yes'):false;
              $result['users'][$userkey]['endmarked'] = isset($profile['end_marked'])?($profile['end_marked']=='yes'):false;
              $result['users'][$userkey]['muted'] = isset($profile['startmuted'])?($profile['startmuted']=='yes'):false;
            }
          }
          $result['id']=$_GET['id'];
          $groups=array();
          foreach($result['groups'] as $group) {
            $groups[]=$group['id'];
          }
          $result['groups']=$groups;
          if($zonesmodule&&empty($permissions['zones'])) {
            $result['zones']=$zonesmodule->getObjectSeczones('confbridge_room', $_GET['id']);
          }
          $result['readonly']=!self::checkEffectivePriv('confbridge_room', $_GET['id'], 'settings_writer');
        }
      } break;
      case "remove-persistent-room": {
        $confmodule = new \confbridge\ConfbridgeModule();
        if(($confmodule)&&isset($_GET['id'])&&self::checkEffectivePriv('confbridge_room', $_GET['id'], 'settings_writer')) { 
          if($zonesmodule) {
            foreach($zonesmodule->getObjectSeczones('confbridge_room', $_GET['id']) as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_room', $_GET['id']);
            }
          }
          $result['success']=$confmodule->removePersistentRoom($_GET['id'])?1:0;
          $confmodule->cancelPersistentRoom($_GET['id']);
        }
      } break;
      case "save-persistent-room": {
        $confmodule = new \confbridge\ConfbridgeModule();
        if(($confmodule)&&isset($_POST['id'])&&self::checkEffectivePriv('confbridge_room', $_POST['id'], 'settings_writer')) { 
          if(isset($_POST['id'])&&($_POST['id']!='')&&($_POST['id']!=$_POST['new_id'])) {
            if($zonesmodule&&empty($permissions['zones'])) {
              foreach($zonesmodule->getObjectSeczones('confbridge_room', $_POST['id']) as $zone) {
                 $zonesmodule->removeSeczoneObject($zone, 'confbridge_room', $_POST['id']);
              }
            }
          }
          if((!isset($_POST['id']))||$_POST['id']=='') {
            if($zonesmodule&&!empty($permissions['zones'])) {
              $eprivs = $zonesmodule->getCurrentPrivs('confbridge_room', $_POST['new_id']);
              $zone = isset($eprivs['settings_writer'])?$eprivs['settings_writer']:false;
              if(!$zone) $zone = isset($eprivs['settings_reader'])?$eprivs['settings_reader']:false;
              if($zone) {
                $zonesmodule->addSeczoneObject($zone, 'confbridge_room', $_POST['new_id']);
              } else {
                $result['success']=';deny';
                break;
              }
            }
          }
          if(getModuleByPath('settings/security/seczones')&&($zonesmodule&&!self::checkZones())) {
            $zones = $zonesmodule->getObjectSeczones('confbridge_room', $_POST['new_id']);
            foreach($zones as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_room', $_POST['new_id']);
            }
            if(isset($_POST['zones'])) foreach($_POST['zones'] as $zone) {
              $zonesmodule->addSeczoneObject($zone, 'confbridge_room', $_POST['new_id']);
            }
          }
          $result['id']=$_POST['new_id'];
          if(!isset($_POST['users'])) $_POST['users']=array(); //fixup empty room
          if(!isset($_POST['groups'])) $_POST['groups']=array(); //and no groups in room
          $result['success']=$confmodule->savePersistentRoom($_POST['id'], $_POST['new_id'], $_POST['alias'], $_POST['pin'], $_POST['maxcount'], $_POST['regex'], $_POST['profile'], $_POST['users'], $_POST['from'], $_POST['to'], $_POST['offset'], $_POST['days'], $_POST['enabled'], $_POST['groups'], $_POST['activeoncall'], $_POST['disallowcallout'])?1:0;
          if(($result['success'])&&($_POST['enabled']=='true')) {
            if($_POST['id']!=$_POST['new_id']) {
              system('/bin/sh -c \'find /var/spool/asterisk/outgoing -name "room_'.$_POST['id'].'_*" -exec rm {} \;\'');
            }
            $days=explode('&', $_POST['days']);
            $ftime=explode(':', $_POST['from']);
            $ttime=explode(':', $_POST['to']);
            $now = new \DateTime();
            $fschedule = new \DateTime();
            $fschedule->setTimezone(new \DateTimeZone('GMT'));
            $fschedule->setTime($ftime[0],$ftime[1]);
            $tschedule = new \DateTime();
            $tschedule->setTimezone(new \DateTimeZone('GMT'));
            $tschedule->setTime($ttime[0],$ttime[1]);
            if($fschedule->getTimestamp()>$tschedule->getTimestamp()) $tschedule->add(new \DateInterval('P1D'));
            $flschedule = clone $fschedule;
            if(isset($_POST['offset'])&&($_POST['offset']!=0)) {
              if($_POST['offset']>0) {
                $flschedule->add(new \DateInterval('PT'.$_POST['offset'].'M'));
              } else {
                $flschedule->sub(new \DateInterval('PT'.(-1*$_POST['offset']).'M'));
              }
            }
            if($flschedule->format('d')>$fschedule->format('d')) {
              $flschedule->sub(new \DateInterval('P1D'));
              $fschedule->sub(new \DateInterval('P1D'));
              $tschedule->sub(new \DateInterval('P1D'));
            } elseif($flschedule->format('d')<$fschedule->format('d')) {
              $flschedule->add(new \DateInterval('P1D'));
              $fschedule->add(new \DateInterval('P1D'));
              $tschedule->add(new \DateInterval('P1D'));
            }
            if($now->getTimestamp()>$fschedule->getTimestamp()||(($_POST['days']!='')&&!in_array(strtolower($flschedule->format('D')),$days))) {
              $fschedule->add(new \DateInterval('P1D'));
              $flschedule->add(new \DateInterval('P1D'));
              if($_POST['days']!='') {
                while(!in_array(strtolower($flschedule->format('D')),$days)) {
                  $fschedule->add(new \DateInterval('P1D'));
                  $flschedule->add(new \DateInterval('P1D'));
                }
              }
            }
            $confmodule->cancelPersistentRoom($_POST['new_id']);
            $confmodule->startPersistentRoom($_POST['new_id'], $fschedule->getTimestamp());
          } else {
            system('/bin/sh -c \'find /var/spool/asterisk/outgoing -name "room_'.$_POST['new_id'].'_*" -exec rm {} \;\'');
          }
        }
      } break;
      case "schedule-persistent-rooms": {
        if(self::checkPriv('settings_writer')) {
          $confmodule = new \confbridge\ConfbridgeModule();
          if($confmodule) {
            $result['success']=$confmodule->schedulePersistentRooms()?1:0;
          }
        }
      } break;
      case "persistent-groups": {
        $module = getModuleByPath('settings/rooms/group');
        $module->json();
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
      <script>
      var card=null;
      var roomprofiles=[];
      var users=[];
      var user=null;
      var group=null;
      var persistent_room_id='';
      function updatePersistentRooms() {
        $.getJSON('/<?=$location?>',{json: 'persistent-rooms'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.rooms.length) {
            for(var i = 0; i < data.rooms.length; i++) {
              if(data.rooms[i].id==persistent_room_id) hasactive=true;
              items.push({id: data.rooms[i].id, title: data.rooms[i].text, active: data.rooms[i].id==persistent_room_id});
            }
          }
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            window.history.pushState(persistent_room_id, $('title').html(), '/<?=$location?>');
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            persistent_room_id='';
            if(data.rooms.length>0) loadPersistentRoom(data.rooms[0].id);
          } else {
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
            sidebar_apply(sbapply);
          }
        });
      }

      if([].indexOf) {
        var find = function(array, value) {
          return array.indexOf(value);
        }
      } else {
        var find = function(array, value) {
          for (var i = 0; i < array.length; i++) {
            if (array[i] === value) return i;
          }
          return -1;
        }
      }

      function updatePersistentRoom() {
        if(persistent_room_id!=0) $.getJSON('/<?=$location?>',{json: 'persistent-room', id: persistent_room_id}).done(function(data) {
          if(typeof data.id != 'undefined') {
            rightsidebar_activate('#sidebarRightCollapse', data.id);
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);

            data.period = {from: data.from, for: data.to};
            data.days = data.days.split('&');
            if(data.days[0]=='') data.days=[];
            user=data.users;
            delete data.users;
            card.setValue(data);
            updateUsers();
            if(data.readonly) card.disable(); else card.enable();
            sidebar_apply(data.readonly?null:sbapply);
            card.show();
          }
        });
      }

      function updateUsers() {
        var users=[];
        if(user.length) {
          for(var i = 0; i < user.length; i++) {
            status='';
            if(user[i].marked&&user[i].admin) status='danger';
            else if(user[i].admin) status='warning';
            else if(user[i].marked) status='success';
            users.push({id: 'user_'+i, text: user[i].callerid, subtext: user[i].chan, class: status, mode: user[i].auto});
          }
        }
        card.setValue({users: {value: users, clean: true}});
      }

      function loadPersistentRoom(aid) {
        persistent_room_id=aid;
        updatePersistentRoom();
      }

      function removeRoomGroup(sender, item) {
        if(typeof item.removed == 'undefined') {
          showdialog('Удаление группы','Вы уверены что действительно хотите удалить группу участников из конференц-комнаты?',"error",['Yes','No'],function(e) {
            if(e=='Yes') {
              item.removed=true;
              if(sender.listRemove(sender.list, item)) sender.list.delete(item.id);
            }
          });
          return false;
        } else {
          return true;
        }
      }

      function newPersistentRoom() {
        persistent_room_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        var data = {id: 'Новая комната', alias: '', profile: 'default_bridge', groups: [], enabled: false, days: ['mon','tue','wed','thu','fri'], period: {utc: false, value: {from: '00:00', for: '23:59'}}, pin: '', maxcount: 0, regex: '', zones: []};
        user=[];
        card.setValue(data);
        card.setValue({period: {utc: true}});
        updateUsers();
        card.enable();
        card.show();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removePersistentRoom() {
        showdialog('Удаление комнаты','Вы уверены что действительно хотите удалить постоянную конференц-комнату?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            $.getJSON('/<?=$location?>',{json: 'remove-persistent-room', id: persistent_room_id}).done(function(data) {
              if(data.success) {
                showalert('success','Конференц-комната успешно удалена');
                updatePersistentRooms();
              } else {
                showalert('warning','Не удалось удалить конференц-комнату');
              }
            });
          }
        });
      }

      function savePersistentRoom() {
        showdialog('Изменение комнаты','Вы уверены что действительно хотите сохранить изменения постоянной конференц-комнаты?',"warning",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = card.getValue();
            data.from = data.period.from;
            data.to = data.period.for;
            data.offset = new moment().utcOffset();
            data.new_id=data.id;
            data.id=persistent_room_id;
            if(data.new_id=='') {
                showalert('warning','Не задан идентификатор комнаты');
                return false;
            }
            data.days = data.days.join('&');
            var users=[];
            for(var i=0; i<data.users.length; i++) {
              users.push(user[data.users[i].substr(5)]);
            }
            data.users=users;
            delete data.period;
            $.ajax({ type: 'POST', url: '/<?=$location?>?json=save-persistent-room', dataType: 'json', data: data}).done(function(data) {
              if(data.success) {
                showalert('success','Конференц-комната успешно изменена');
                persistent_room_id = data.id;
                updatePersistentRooms();
                updatePersistentRoom();
              } else {
                showalert('warning','Не удалось изменить конференц-комнату');
              }
            });
          }
        });
      }

      function removePersistentRoomUser(sender, user) {
        removeRoomUser(user.id.substr(5));
        return false;
      }

      function editPersistentRoomUser(sender, user) {
        editRoomUser(user.id.substr(5));
      }

      function switchModePersistentRoomUser(sender, entry) {
        user[entry.id.substr(5)].auto=entry.control.getValue();
      }

      function sbselect(e, item) {
        loadPersistentRoom(item);
      }

      function sbapply(e) {
        savePersistentRoom();
      }

<?php
  if(self::checkPriv('settings_writer')) {
?>

      function sbadd(e) {
        newPersistentRoom();
      }

      function sbdel(e) {
        removePersistentRoom();
      }

<?php
  } else {
?>

    var sbadd=null;
    var sbdel=null;

<?php
  }
?>

      $(function () {
        var items=[];
        rightsidebar_set('#sidebarRightCollapse', items);
        rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
        sidebar_apply(null);

        card = new widgets.section(rootcontent,null);
        obj = new widgets.input(card, {id: 'id', pattern: '[а-яА-Яa-zA-Z0-9«»_ -]+', placeholder: 'unique_id'}, "Наименование конференции", "Наименовение конференц-комнаты для оператора");
<?php
        if(getModuleByPath('settings/security/seczones')) {
          $zonesmodule=getModuleByClass('core\SecZones');
          if($zonesmodule) $zonesmodule->getCurrentSeczones();
          if($zonesmodule&&empty($permissions['zones'])) {
            printf('var values = [];');
            foreach($zonesmodule->getSeczones() as $zone => $name) {
              printf('values.push({id: "%s", text: "%s"});', $zone, $name);
            }
            printf('obj = new widgets.collection(card, {id: "zones", value: values}, "Зоны безопасности");');
          }
        }
?>
        obj = new widgets.input(card, {id: 'alias'}, "Исходящий синоним конференции", "Отображаемое наименование и исходящий номер конференц-комнаты в формате: <b>[Имя]</b><i>[&lt;номер&gt;]</i>");
        obj = new widgets.select(card, {id: 'profile'}, "Профиль конференц-комнаты", "Профиль конференц-комнаты определяет набор голосовых сообщений, режим видеовещания и максимально допустимое количество участников проводимой конференции");
        obj = new widgets.buttons(card, {id: 'enabled', clean: true, value: [{id: false, text: _('off',"Выключена"), checked: true},{id: true, text: _('on',"Включена")}]}, "Режим активности комнаты");
        var subcard = new widgets.section(card,null);
        subcard.node.classList.add('row');
        cont = new widgets.columns(subcard,2);
        cont.node.classList.add('form-group');
        obj = new widgets.checkbox(cont, {id: 'activeoncall', value: false}, "Активировать при наличии участников", "Включает возможность дозвониться в конференц-комнату, если в ней присутствует хотя бы один участник.");
        cont = new widgets.columns(subcard,2);
        cont.node.classList.add('form-group');
        obj = new widgets.checkbox(cont, {id: 'disallowcallout', value: false}, "Запретить оператору сбор неактивной комнаты", "Позволяет ограничить оператору возможность вызова участников неактивной конференции.<br>Если у оператора есть право осуществлять исходящие вызовы, то данная опция к нему не применяется.");
        obj = new widgets.section(card, null);
        obj.node.classList.add('form-group');
        obj.node.classList.add('text-center');
        obj = new widgets.buttons(obj, {id: 'days', clean: true, multiple: true, value: [
         {id: 'mon', text: _('monday',"Понедельник"), shorttext: _('mon',"Пн"), checked: true},
         {id: 'tue', text: _('tuesday',"Вторник"), shorttext: _('tue',"Вт"), checked: true},
         {id: 'wed', text: _('wednessday',"Среда"), shorttext: _('wed',"Ср"), checked: true},
         {id: 'thu', text: _('thusday',"Четверг"), shorttext: _('thu',"Чт"), checked: true},
         {id: 'fri', text: _('friday',"Пятница"), shorttext: _('fri',"Пт"), checked: true},
         {id: 'sat', text: _('saturday',"Суббота"), shorttext: _('sat',"Сб"), checked: false},
         {id: 'sun', text: _('sunday',"Воскресенье"), shorttext: _('sun',"Вс"), checked: false}
        ]});
        obj = new widgets.datetimefromto(card, {id: 'period', format: 'HH:mm', value: {from: '00:00', for: '23:59'}});
        obj.setValue({utc: true});
        obj = new widgets.input(card, {id: 'pin', pattern: '[0-9]+'}, "Номер конференц-комнаты", "Задает номер конференции, запрашиваемый при входящем вызове");
        obj = new widgets.input(card, {id: 'maxcount', pattern: '[0-9]+'}, "Максимальное количество участников", "Позволяет переопределить максимальное количество участников проводимой конференции");
        obj = new widgets.input(card, {id: 'regex'}, "Шаблон фильтра", "Задает регулярное выражение фильтра входящих номеров. Если номер соответствует шаблону фильтра, доступ для такого номера будет запрещен к проводимой конференции.<br>Исключением являются номера явно добавленные в список участников конференц-комнаты.<small><br><br><b>Пример:</b> <i>.*</i><br><b>Действие:</b> Разрешает входящие подключения только явному перечню участников.<br><br><b>Пример:</b> <i>((8|+7)9[0-9]{9})|(650[0-9]{3})</i><br><b>Действие:</b> Запрещает входящие подключения сотовых телефонов и шестизначных номеров начинающихся с 650.</small>");

        obj = new widgets.section(card, null);
        obj.node.classList.add('form-group');
        obj.node.classList.add('text-center');
        obj = new widgets.button(obj, {onClick: showUserAdd, class: 'success'}, "Добавить участника");
        obj = new widgets.list(card, {id: 'users', controls: [{id: 'mode', class: 'buttons', initval: {clean: true, value: [{id: false, text: _('manual',"Ручной"), checked: true},{id: true, text: _('auto',"Авто")}]}}], remove: true, edit: true}, "Список участников конференц комнаты", "Задает список участников конференц-комнаты.<br>Участники, объявленные в настройках конференц-комнаты переопределяют профили совпадающих абонентов из включаемых групп участников.<br>Участники могут быть автоматически вызваны при сборе селектора по расписанию переключением режима в \"Автоматический\"");
        obj.onRemove = removePersistentRoomUser;
        obj.onEdit = editPersistentRoomUser;
        obj.onControlAction = switchModePersistentRoomUser;
        obj = new widgets.collection(card, {id: 'groups'}, "Группы участников", "Определяет набор групп участников конференц комнаты. Одна группа может быть включена в несколько конференц-комнат.");
        obj.onRemove = removeRoomGroup;
        card.hide();
        $.getJSON('/<?=$location?>',{json: 'room-profiles'}).done(function(data) {
          for(var i=0; i<data.profiles.length; i++) {
            roomprofiles.push({id: data.profiles[i].id, text: data.profiles[i].title});
          }
          card.setValue({profile: {value: roomprofiles, clean: true}});
          $.getJSON('/<?=$location?>',{json: 'persistent-groups'}).done(function(data2) {
            card.setValue({groups: {value: data2.groups, clean: true}});
            updatePersistentRooms();
          });
        });
      })
      </script>
    <?php
  }

  public function render() {
    $module=new \confbridge\RoomsSettings();
    if(method_exists($module, 'dialog')) $module->dialog();
    ?>
        <input type="password" hidden/>
    <?php
  }

}

?>