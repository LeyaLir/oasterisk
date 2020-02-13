<?php

namespace confbridge;

class PersistentGroupSettings extends \core\ViewModule {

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
    return 'settings/rooms/group';
  }

  public static function getMenu() {
    return array('Группы участников', 2, "oi oi-people");
  }

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-confbridge');
    $result &= self::checkPriv('settings_reader');
    return $result;
  }

  private static function ordergroup($a, $b) {
    return strcmp($a,$b);
  }

  public static function getZoneInfo() {
    $result = array();
    $result['zoneClass'] = 'confbridge_group';
    $result['getObjects'] = function () {
                              $groups = array();
                              $confmodule = new \confbridge\ConfbridgeModule();
                              if($confmodule) {
                                $groups=$confmodule->getGroups();
                              }
                              usort($groups, array(__CLASS__, "ordergroup"));
                              foreach($groups as $groupkey => $group) {
                                $groups[$groupkey]=array('id' => $group, 'text' => $group);
                              }
                              return $groups;
                            };
    return $result;
  }

  public static function getObjects() {
    $getObjects = self::getZoneInfo()['getObjects'];
    return $getObjects();
  }

  public function json() {
    $zonesmodule=getModuleByClass('\core\SecZones');
    if($zonesmodule) $zonesmodule->getCurrentSeczones();
    $result = array();
    switch($_GET['json']) {
      case "persistent-groups": {
        $groups=self::getObjects();
        foreach($groups as $group) {
          if(self::checkEffectivePriv('confbridge_group', $group['id'], 'settings_reader')) $result['groups'][]=$group;
        }
      } break;
      case "persistent-group": {
        $confmodule = new \confbridge\ConfbridgeModule();
        if(($confmodule)&&isset($_GET['id'])&&self::checkEffectivePriv('confbridge_group', $_GET['id'], 'settings_reader')) { 
          $reader = new \IniReader();
          $confbridgecfg = $reader->readFile('/etc/asterisk/confbridge.conf');
          $result=$confmodule->getPersistentGroup($_GET['id']);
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
          if($zonesmodule&&!self::checkZones()) {
            $result['zones']=$zonesmodule->getObjectSeczones('confbridge_group', $_GET['id']);
          }
          $result['readonly']=!self::checkEffectivePriv('confbridge_group', $_GET['id'], 'settings_writer');
        }
      } break;
      case "remove-persistent-group": {
        $confmodule=new \confbridge\ConfbridgeModule();
        if(($confmodule)&&isset($_GET['id'])&&self::checkEffectivePriv('confbridge_group', $_GET['id'], 'settings_writer')) { 
          if($zonesmodule) {
            foreach($zonesmodule->getObjectSeczones('confbridge_group', $_GET['id']) as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_group', $_GET['id']);
            }
          }
          $result['success']=$confmodule->removePersistentGroup($_GET['id'])?1:0;
          $rooms=$confmodule->getRooms();
          foreach($rooms as $room) {
            $group_cnt=$this->ami->DBget('conf_'.$room, 'groups');
            $groups = array();
            for($i=1; $i<=$group_cnt; $i++) {
              $groups[]=$this->ami->DBget('conf_'.$room, 'group_'.$i.'/id');
            }
            if(in_array($_GET['id'],$groups)) {
              $confmodule->cancelPersistentRoom($room);
            }
          }
          $confmodule->schedulePersistentRooms();
        }
      } break;
      case "save-persistent-group": {
        $confmodule = new \confbridge\ConfbridgeModule();
        if(($confmodule)&&isset($_POST['id'])&&self::checkEffectivePriv('confbridge_group', $_POST['id'], 'settings_writer')) { 
          if(isset($_POST['id'])&&($_POST['id']!='')&&($_POST['id']!=$_POST['new_id'])) {
            if($zonesmodule&&!self::checkZones()) {
              foreach($zonesmodule->getObjectSeczones('confbridge_group', $_POST['id']) as $zone) {
                 $zonesmodule->removeSeczoneObject($zone, 'confbridge_group', $_POST['id']);
              }
            }
          }
          if((!isset($_POST['id']))||$_POST['id']=='') {
            if($zonesmodule&&!empty($permissions['zones'])) {
              $eprivs = $zonesmodule->getCurrentPrivs('confbridge_group', $_POST['new_id']);
              $zone = isset($eprivs['settings_writer'])?$eprivs['settings_writer']:false;
              if(!$zone) $zone = isset($eprivs['settings_reader'])?$eprivs['settings_reader']:false;
              if($zone) {
                $zonesmodule->addSeczoneObject($zone, 'confbridge_group', $_POST['new_id']);
              } else {
                $result['success']=';deny';
                break;
              }
            }
          }
          if(getModuleByPath('settings/security/seczones')&&($zonesmodule&&!self::checkZones())) {
            $zones = $zonesmodule->getObjectSeczones('confbridge_group', $_POST['new_id']);
            foreach($zones as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_group', $_POST['new_id']);
            }
            if(isset($_POST['zones'])) foreach($_POST['zones'] as $zone) {
              $zonesmodule->addSeczoneObject($zone, 'confbridge_group', $_POST['new_id']);
            }
          }
          $result['id']=$_POST['new_id'];
          $result['success']=$confmodule->savePersistentGroup($_POST['id'], $_POST['new_id'], $_POST['users'])?1:0;
          if($result['success']) {
            $rooms=$confmodule->getRooms();
            foreach($rooms as $room) {
              $group_cnt=$this->ami->DBGet('conf_'.$room, 'groups');
              $groups = array();
              for($i=1; $i<=$group_cnt; $i++) {
                $groups[]=$this->ami->DBGet('conf_'.$room, 'group_'.$i.'/id');
              }
              if(in_array($_POST['id'],$groups)) {
                $confmodule->cancelPersistentRoom($room);
              }
            }
          }
          $confmodule->schedulePersistentRooms();
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
      <script>
      var card = null;
      var persistent_group_id='';
      function updatePersistentGroups() {
        $.getJSON('/<?=$location?>',{json: 'persistent-groups'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.groups.length) {
            for(var i = 0; i < data.groups.length; i++) {
              if(data.groups[i].id==persistent_group_id) hasactive=true;
              items.push({id: data.groups[i].id, title: data.groups[i].text, active: data.groups[i].id==persistent_group_id});
            }
          }
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            window.history.pushState(persistent_group_id, $('title').html(), '/<?=$location?>');
            persistent_group_id='';
            sidebar_apply(null);
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);;
            if(data.groups.length>0) loadPersistentGroup(data.groups[0].id);
          } else {
            sidebar_apply(sbapply);
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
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

      function updatePersistentGroup() {
        if(persistent_group_id!=0) $.getJSON('/<?=$location?>',{json: 'persistent-group', id: persistent_group_id}).done(function(data) {
          if(data.id !== undefined) {
            rightsidebar_activate('#sidebarRightCollapse', data.id);
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
            user=data.users;
            delete data.users;
            card.setValue(data);
            updateUsers();
            card.show();
            if(data.readonly) {
              card.disable();
              userdialog.disable();
            } else {
              card.enable();
              userdialog.enable();
            }
            sidebar_apply(data.readonly?null:sbapply);
          }
        });
      }

      function updateUsers() {
        var users=[];
        if(user.length) {
          for(var i = 0; i < user.length; i++) {
            status='';
            if(user[i].marked&&user[i].admin) status='danger';
            else if(user[i].admin) status='primary';
            else if(user[i].marked) status='success';
            users.push({id: 'user_'+i, text: user[i].callerid, subtext: user[i].chan, class: status, mode: user[i].auto});
          }
        }
        card.setValue({users: {value: users, clean: true}});
      }

      function loadPersistentGroup(aid) {
        persistent_group_id=aid;
        updatePersistentGroup();
      }

      function newPersistentGroup() {
        persistent_group_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        card.setValue({id: 'Новая группа участников', zones: []});
        user=[];
        updateUsers();
        card.show();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removePersistentGroup() {
        showdialog('Удаление группы','Вы уверены что действительно хотите удалить постоянную группу участников конференц-комнат?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            $.getJSON('/<?=$location?>',{json: 'remove-persistent-group', id: persistent_group_id}).done(function(data) {
              if(data.success) {
                showalert('success','Группа участников успешно удалена');
                updatePersistentGroups();
              } else {
                showalert('warning','Не удалось удалить группу участников');
              }
            });
          }
        });
      }

      function savePersistentGroup() {
        showdialog('Изменение группы','Вы уверены что действительно хотите сохранить изменения группы участников?',"warning",['Yes','No'],function(e) {
          if(e=='Yes') {
            var group=card.getValue();
            if(group.id=='') {
                showalert('warning','Не задан идентификатор группы');
                return false;
            }
            var users=[];
            for(var i=0; i<group.users.length; i++) {
              users.push(user[group.users[i].substr(5)]);
            }
            $.ajax({ type: 'POST', url: '/<?=$location?>?json=save-persistent-group', dataType: 'json', data: {id: persistent_group_id, new_id: group.id, zones: group.zones, users: users}}).done(function(data) {
              if(data.success) {
                showalert('success','Группа участников успешно изменена');
                persistent_group_id = data.id;
                updatePersistentGroups();
                updatePersistentGroup();
              } else {
                showalert('warning','Не удалось изменить группу участников');
              }
            });
          }
        });
      }

      function removeGroupUser(sender, user) {
        removeRoomUser(user.id.substr(5));
        return false;
      }

      function editGroupUser(sender, user) {
        editRoomUser(user.id.substr(5));
      }

      function switchModeGroupUser(sender, entry) {
        user[entry.id.substr(5)].auto=entry.control.getValue();
      }

      function sbselect(e, item) {
        loadPersistentGroup(item);
      }

      function sbapply(e) {
        savePersistentGroup();
      }

<?php
  if(self::checkPriv('settings_writer')) {
?>

      function sbadd(e) {
        newPersistentGroup();
      }

      function sbdel(e) {
        removePersistentGroup();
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
        obj = new widgets.input(card, {id: 'id', pattern: '[а-яА-Яa-zA-Z0-9«»_ -]+', placeholder: 'unique_id'}, "Наименование группы", "Наименовение группы участников конференц-комнат");
<?php
        if(getModuleByPath('settings/security/seczones')) {
          $zonesmodule=getModuleByClass('\core\SecZones');
          if($zonesmodule) $zonesmodule->getCurrentSeczones();
          if($zonesmodule&&!self::checkZones()) {
            printf('var values = [];');
            foreach($zonesmodule->getSeczones() as $zone => $name) {
              printf('values.push({id: "%s", text: "%s"});', $zone, $name);
            }
            printf('obj = new widgets.collection(card, {id: "zones", value: values}, "Зоны безопасности");');
          }
        }
?>
        obj = new widgets.section(card, null);
        obj.node.classList.add('form-group');
        obj.node.classList.add('text-center');
        obj = new widgets.button(obj, {onClick: showUserAdd, class: 'success'}, "Добавить участника");
        obj = new widgets.list(card, {id: 'users', controls: [{id: 'mode', class: 'buttons', initval: {small: true, clean: true, value: [{id: false, text: _('manual',"Ручной"), checked: true},{id: true, text: _('auto',"Авто")}]}}], remove: true, edit: true}, "Список абонентов группы участников конференц комнат", "Позволяет задать постоянный переиспользуемый список участников, который можно указывать в разных конференц-комнатах.<br>Участники могут быть автоматически вызваны при сборе селектора по расписанию переключением режима в \"Автоматический\"");
        obj.onRemove = removeGroupUser;
        obj.onEdit = editGroupUser;
        obj.onControlAction = switchModeGroupUser;
        card.hide();
        updatePersistentGroups();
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