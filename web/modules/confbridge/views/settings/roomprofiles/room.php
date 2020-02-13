<?php

namespace confbridge;

class RoomSettings extends \core\ViewModule {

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
    return 'settings/roomprofiles/room';
  }

  public static function getMenu() {
    return array('Профили конф.-комнат', 1, "oi oi-home");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-confbridge');
    return $result;
  }

  public static function getZoneInfo() {
    $result = array();
    $result['zoneClass'] = 'confbridge_profile';
    $result['getObjects'] = function () {
                              $reader = new \IniReader();
                              $data = $reader->readFile('/etc/asterisk/confbridge.conf');
                              $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
                              $profiles=array();
                              foreach($data as $k => $v) {
                                if(isset($v['type'])&&($v['type']=='bridge')) {
                                  $profile=array();
                                  $profile['id'] = $k;
                                  $profile['text'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
                                  $profiles[]=$profile;
                                }
                              }
                              return $profiles;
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
      case "room-profiles": {
        $result['profiles'] = array();
        $profiles=self::getObjects();
        foreach($profiles as $profile) {
          if(self::checkEffectivePriv('confbridge_profile', $profile['id'], 'settings_reader')) $result['profiles'][]=array('id' => $profile['id'], 'title' => $profile['text']);
        }
      } break;
      case "room-profile": {
        if(isset($_GET['room'])&&self::checkEffectivePriv('confbridge_profile', $_GET['room'], 'settings_reader')) { 
          $profile = array();
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
          if(isset($data[$_GET['room']])) {
            $k = $_GET['room'];
            $v = $data[$k];
            if(isset($v['type'])&&($v['type']=='bridge')) {
              $profile['id'] = $k;
              $profile['title'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
              $profile['max_members'] = self::getValue($v, 'max_members', 0);
              $profile['record_conference'] = self::getValue($v, 'record_conference', false);
//              $profile['record_file'] = self::getValue($v, 'record_file', '');
//              $profile['internal_sample_rate'] = self::getValue($v, 'internal_sample_rate', 'auto');
//              $profile['mixing_interval'] = self::getValue($v, 'mixing_interval', 20);
              $profile['video_mode'] = self::getValue($v, 'video_mode', 'none');
//              $profile['language'] = self::getValue($v, 'language', 'ru');
//              $profile['regcontext'] = self::getValue($v, 'regcontext', '');
              $profile['sound_join'] = self::getValue($v, 'sound_join', 'confbridge-join');
              $profile['sound_leave'] = self::getValue($v, 'sound_leave', 'confbridge-leave');
              $profile['sound_has_joined'] = self::getValue($v, 'sound_has_joined', 'conf-hasjoin');
              $profile['sound_has_left'] = self::getValue($v, 'sound_has_left', 'conf-hasleft');
              $profile['sound_kicked'] = self::getValue($v, 'sound_kicked', 'conf-kicked');
              $profile['sound_muted'] = self::getValue($v, 'sound_muted', 'conf-muted');
              $profile['sound_unmuted'] = self::getValue($v, 'sound_unmuted', 'conf-unmuted');
              $profile['sound_only_person'] = self::getValue($v, 'sound_only_person', 'conf-onlyperson');
              $profile['sound_only_one'] = self::getValue($v, 'sound_only_one', 'conf-onlyone');
              $profile['sound_there_are'] = self::getValue($v, 'sound_there_are', 'conf-thereare');
              $profile['sound_other_in_party'] = self::getValue($v, 'sound_other_in_party', 'conf-otherinparty');
              $profile['sound_place_into_conference'] = self::getValue($v, 'sound_place_into_conference', 'conf-placeintoconf');
              $profile['sound_wait_for_leader'] = self::getValue($v, 'sound_wait_for_leader', 'conf-waitforleader');
              $profile['sound_leader_has_left'] = self::getValue($v, 'sound_leader_has_left', 'conf-leaderhasleft');
              $profile['sound_get_pin'] = self::getValue($v, 'sound_get_pin', 'conf-getpin');
              $profile['sound_invalid_pin'] = self::getValue($v, 'sound_invalid_pin', 'conf-invalidpin');
              $profile['sound_locked'] = self::getValue($v, 'sound_locked', 'conf-locked');
              $profile['sound_locked_now'] = self::getValue($v, 'sound_locked_now', 'conf-lockednow');
              $profile['sound_unlocked_now'] = self::getValue($v, 'sound_unlocked_now', 'conf-unlockednow');
              $profile['sound_error_menu'] = self::getValue($v, 'sound_error_menu', 'conf-errormenu');
              $profile['sound_begin'] = self::getValue($v, 'sound_begin', 'confbridge-begin-leader');
              if($zonesmodule&&empty($permissions['zones'])) {
                $profile['zones']=$zonesmodule->getObjectSeczones('confbridge_profile', $k);
              }
              $profile['readonly']=!self::checkEffectivePriv('confbridge_profile', $k, 'settings_writer');
            }
          }
          $result=$profile;
        }
      } break;
      case "set-room-profile": {
        if(isset($_GET['id'])&&self::checkEffectivePriv('confbridge_profile', $_GET['id'], 'settings_writer')) {
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
          $writer = new \IniWriter();
          if(isset($_GET['orig_id'])&&($_GET['orig_id']!='')&&($_GET['orig_id']!=$_GET['id'])) {
            if(isset($data[$_GET['id']])) {
              $result['profile_id']=';exists';
              break;
            }
            if($zonesmodule&&!self::checkZones()) {
              foreach($zonesmodule->getObjectSeczones('confbridge_profile', $_GET['orig_id']) as $zone) {
                 $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['orig_id']);
              }
            }
            if(isset($data[$_GET['orig_id']]))
              unset($data[$_GET['orig_id']]);
            $data[$_GET['id']]=array();
          }
          if((!isset($_GET['orig_id']))||$_GET['orig_id']=='') {
            if(isset($data[$_GET['id']])) {
              $result['profile_id']=';exists';
              break;
            }
            if($zonesmodule&&!empty($permissions['zones'])) {
              $eprivs = $zonesmodule->getCurrentPrivs('confbridge_profile', $_GET['id']);
              $zone = isset($eprivs['settings_writer'])?$eprivs['settings_writer']:false;
              if(!$zone) $zone = isset($eprivs['settings_reader'])?$eprivs['settings_reader']:false;
              if($zone) {
                $zonesmodule->addSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
              } else {
                $result['profile_id']=';deny';
                break;
              }
            }
            $data[$_GET['id']]=array();
          }
          if(getModuleByPath('settings/security/seczones')&&($zonesmodule&&empty($permissions['zones']))) {
            $zones = $zonesmodule->getObjectSeczones('confbridge_profile', $_GET['id']);
            foreach($zones as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
            }
            if(isset($_GET['zones'])) foreach($_GET['zones'] as $zone) {
              $zonesmodule->addSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
            }
          }
          self::setSectionValue($data, $_GET['id'], 'type', 'bridge');
          self::setSectionValue($data, $_GET['id'], 'max_members',$_GET['max_members']);
          self::setSectionValue($data, $_GET['id'], 'record_conference', $_GET['record_conference']);
//          self::setSectionValue($data, $_GET['id'], 'record_file', $_GET['record_file']);
//          self::setSectionValue($data, $_GET['id'], 'internal_sample_rate', $_GET['internal_sample_rate']);
//          self::setSectionValue($data, $_GET['id'], 'mixing_interval', $_GET['mixing_interval']);
          self::setSectionValue($data, $_GET['id'], 'video_mode', $_GET['video_mode']);
//          self::setSectionValue($data, $_GET['id'], 'language', $_GET['language']);
//          self::setSectionValue($data, $_GET['id'], 'regcontext', $_GET['regcontext']);
          self::setSectionValue($data, $_GET['id'], 'sound_join', $_GET['sound_join']);
          self::setSectionValue($data, $_GET['id'], 'sound_leave', $_GET['sound_leave']);
          self::setSectionValue($data, $_GET['id'], 'sound_has_joined', $_GET['sound_has_joined']);
          self::setSectionValue($data, $_GET['id'], 'sound_has_left', $_GET['sound_has_left']);
          self::setSectionValue($data, $_GET['id'], 'sound_kicked', $_GET['sound_kicked']);
          self::setSectionValue($data, $_GET['id'], 'sound_muted', $_GET['sound_muted']);
          self::setSectionValue($data, $_GET['id'], 'sound_unmuted', $_GET['sound_unmuted']);
          self::setSectionValue($data, $_GET['id'], 'sound_only_person', $_GET['sound_only_person']);
          self::setSectionValue($data, $_GET['id'], 'sound_only_one', $_GET['sound_only_one']);
          self::setSectionValue($data, $_GET['id'], 'sound_there_are', $_GET['sound_there_are']);
          self::setSectionValue($data, $_GET['id'], 'sound_other_in_party', $_GET['sound_other_in_party']);
          self::setSectionValue($data, $_GET['id'], 'sound_place_into_conference', $_GET['sound_place_into_conference']);
          self::setSectionValue($data, $_GET['id'], 'sound_wait_for_leader', $_GET['sound_wait_for_leader']);
          self::setSectionValue($data, $_GET['id'], 'sound_leader_has_left', $_GET['sound_leader_has_left']);
          self::setSectionValue($data, $_GET['id'], 'sound_get_pin', $_GET['sound_get_pin']);
          self::setSectionValue($data, $_GET['id'], 'sound_invalid_pin', $_GET['sound_invalid_pin']);
          self::setSectionValue($data, $_GET['id'], 'sound_locked', $_GET['sound_locked']);
          self::setSectionValue($data, $_GET['id'], 'sound_locked_now', $_GET['sound_locked_now']);
          self::setSectionValue($data, $_GET['id'], 'sound_unlocked_now', $_GET['sound_unlocked_now']);
          self::setSectionValue($data, $_GET['id'], 'sound_error_menu', $_GET['sound_error_menu']);
          self::setSectionValue($data, $_GET['id'], 'sound_begin', $_GET['sound_begin']);
          $comments[$_GET['id']][';title'] = $_GET['title'];
          $writer->comments=$comments;
          file_put_contents('/etc/asterisk/confbridge.conf', $writer->writeToString($data));
          $confmodule = new \confbridge\ConfbridgeModule();
          if($confmodule&&$confmodule->configReload()) {
            $result['profile_id']=$_GET['id'];
          }
        }
      } break;
      case "remove-room-profile": {
        if(isset($_GET['id'])&&self::checkEffectivePriv('confbridge_profile', $_GET['id'], 'settings_writer')) {
          $result['profile_id']='';
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          if(isset($data[$_GET['id']])) {
            $v = $data[$_GET['id']];
            if(isset($v['type'])&&($v['type']=='bridge')) {
              if($zonesmodule) {
                foreach($zonesmodule->getObjectSeczones('confbridge_profile', $_GET['id']) as $zone) {
                  $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
                }
              }
              unset($data[$_GET['id']]);
              $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
              $writer = new \IniWriter();
              $writer->comments=$comments;
              file_put_contents('/etc/asterisk/confbridge.conf', $writer->writeToString($data));
              $confmodule = new \confbridge\ConfbridgeModule();
              if($confmodule&&$confmodule->configReload()) {
                $result['profile_id']='';
              }
            }
          }
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
      <script>
      var room_profile_id='';
      var card = null;
      function updateRooms() {
        $.getJSON('/<?=$location?>',{json: 'room-profiles'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.profiles.length) {
            for(var i = 0; i < data.profiles.length; i++) {
              if(data.profiles[i].id==room_profile_id) hasactive=true;
              items.push({id: data.profiles[i].id, title: (data.profiles[i].title!='')?data.profiles[i].title:data.profiles[i].id, active: data.profiles[i].id==room_profile_id});
            }
          };
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            var profile=$('#room-profile-data');
            card.hide();
            window.history.pushState(room_profile_id, $('title').html(), '/<?=$location?>');
            room_profile_id='';
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            if(data.profiles.length>0) loadRoom(data.profiles[0].id);
          } else {
            sidebar_apply(sbapply);
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
            loadRoom(room_profile_id);
          }
        });
      }

      function loadRoom(profile_id) {
        $.getJSON('/<?=$location?>',{json: 'room-profile', room: profile_id}).done(function(data) {
            if(data.id==profile_id) {
              room_profile_id=data.id;
              rightsidebar_activate('#sidebarRightCollapse', room_profile_id);
              rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
              card.setValue(data);
              card.show();
              if(data.readonly) card.disable(); else card.enable();
              sidebar_apply(data.readonly?null:sbapply);
            }
        });
      }

      function sendRoomData() {
        var data = card.getValue();
        data.orig_id = room_profile_id;
        data.json = 'set-room-profile';
        $.getJSON('/<?=$location?>', data).done(function(data) {
         if(data.profile_id[0]==';') {
            switch(data.profile_id) {
              case ";exists": showalert('danger','Профиль с таким идентификатором уже существует'); break;
            }
          } else {
            showalert('success','Профиль конференц-комнаты успешно изменен');
            room_profile_id=data.profile_id;
            updateRooms();
          }
        });
      }

      function sendRoom() {
        var proceed = false;
        var data = card.getValue();
        data.orig_id = room_profile_id;
        if(data.id=='') {
          showalert('warning','Не задан идентификатор профиля');
          return false;
        }
        if((data.orig_id!='')&&(data.id!=data.orig_id)) {
          showdialog('Идентификатор профиля изменен','Выберите действие с профилем:',"warning",['Rename','Copy', 'Cancel'],function(e) {
            if(e=='Rename') {
              proceed=true;
            }
            if(e=='Copy') {
              proceed=true;
              room_profile_id='';
            }
            if(proceed) {
              sendRoomData();
            }
          });
        } else {
          proceed=true;
        }
        if(proceed) {
          sendRoomData();
        }
      }

      function addRoom() {
        room_profile_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        var data={id: 'custom_bridge',
         title: 'Произвольная комната',
         max_members: '',
         record_conference: '',
         video_mode: '',
         sound_join: '',
         sound_leave: '',
         sound_has_joined: '',
         sound_has_left: '',
         sound_kicked: '',
         sound_muted: '',
         sound_unmuted: '',
         sound_only_person: '',
         sound_only_one: '',
         sound_there_are: '',
         sound_other_in_party: '',
         sound_wait_for_leader: '',
         sound_leader_has_left: '',
         sound_place_into_conference: '',
         sound_get_pin: '',
         sound_invalid_pin: '',
         sound_locked: '',
         sound_locked_now: '',
         sound_unlocked_now: '',
         sound_error_menu: '',
         sound_begin: ''
        }
        card.setValue(data);
        card.show();
        card.enable();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removeRoom() {
        showdialog('Удаление профиля','Вы уверены что действительно хотите удалить профиль конференц-комнаты?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = {};
            data.json = 'remove-room-profile';
            data.id = room_profile_id;
            $.getJSON('/<?=$location?>', data).done(function(data) {
              room_profile_id='';
              updateRooms();
            });
          }
        });
      }

      function sbselect(e, item) {
        loadRoom(item);
      }

      function sbapply(e) {
        sendRoom();
      }

<?php
  if(self::checkPriv('settings_writer')) {
?>

      function sbadd(e) {
        addRoom();
      }

      function sbdel(e) {
        removeRoom();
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
        obj = new widgets.input(card, {id: 'id', pattern: '[a-zA-Z0-9_-]+'}, "Идентификатор профиля");
        obj = new widgets.input(card, {id: 'title'}, "Наименование профиля");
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
        obj = new widgets.input(card, {id: 'max_members', pattern: '[0-9]+', value: 0}, "Максимальное количество участников");
        obj = new widgets.checkbox(card, {single: true, id: 'record_conference', value: false}, "Записывать конференцию", "Включает аудио запись конференции. По умолчанию имя записи формируется как confbgidge-<имя профиля>-<дата_время>.wav и рекомендуется использовать функцию CONFBRIDGE() для установки значения имени файла аудиозаписи.");
        obj = new widgets.select(card, {id: 'video_mode', value: [{id: 'none', text: 'Отключено'}, {id: 'follow_talker', text: 'Текущий говорящий участник'}, {id: 'last_marked', text: 'Последний ведущий'}, {id: 'first_marked', text: 'Первый ведущий'}]}, "Режим презентации видео");
        obj = new widgets.select(card, {id: 'sound_join', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при подключении");
        obj = new widgets.select(card, {id: 'sound_leave', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при отключении ");
        obj = new widgets.select(card, {id: 'sound_has_joined', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при подключении до имени");
        obj = new widgets.select(card, {id: 'sound_has_left', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при отключении до имени");
        obj = new widgets.select(card, {id: 'sound_kicked', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при отбое оператором");
        obj = new widgets.select(card, {id: 'sound_muted', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при отключении звука");
        obj = new widgets.select(card, {id: 'sound_unmuted', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при включении звука");
        obj = new widgets.select(card, {id: 'sound_only_person', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение о количестве участников");
        obj = new widgets.select(card, {id: 'sound_only_one', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение о наличии участников");
        obj = new widgets.select(card, {id: 'sound_there_are', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при единственном участнике");
        obj = new widgets.select(card, {id: 'sound_other_in_party', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при двух участниках");
        obj = new widgets.select(card, {id: 'sound_wait_for_leader', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при ожидании <i>ведущего</i> участника");
        obj = new widgets.select(card, {id: 'sound_leader_has_left', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при подключении <i>ведущего</i> участника");
        obj = new widgets.select(card, {id: 'sound_place_into_conference', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при отключении <i>ведущего</i> участника");
        obj = new widgets.select(card, {id: 'sound_get_pin', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при запросе пин-кода");
        obj = new widgets.select(card, {id: 'sound_invalid_pin', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при неверном вводе пин-кода");
        obj = new widgets.select(card, {id: 'sound_locked', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при попытке подключения к закрытой комнате");
        obj = new widgets.select(card, {id: 'sound_locked_now', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при блокировке комнаты");
        obj = new widgets.select(card, {id: 'sound_unlocked_now', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при разблокировке комнаты");
        obj = new widgets.select(card, {id: 'sound_error_menu', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при наборе неверного пункта меню");
        obj = new widgets.select(card, {id: 'sound_begin', value: sound_data, clean: true, search: true}, "Произвольное звуковое оповещение при подключении первого <i>ведущего</i> участника");
        card.hide();
        updateRooms();
      })
      </script>
    <?php
  }

  public function render() {
    ?>
    <?php
  }

}

?>