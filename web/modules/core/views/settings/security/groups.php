<?php

namespace core;

class GroupsSecuritySettings extends ViewModule {

  public static function getLocation() {
    return 'settings/security/groups';
  }

  public static function getMenu() {
    return array("Профили безопасности", 2, "oi oi-people");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('security_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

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

  public static function reloadConfig() {
    global $ami;
    $ami->send_request('Command', array('Command' => 'manager reload'));
  }

  public static function addMenu(&$menu, $link, $icon, $title, &$submenu=null, $active=false) {
     $menu[]=array('id' => $link, 'icon' => $icon, 'text' => $title, 'value' => &$submenu, 'active' => $active);
  }

  public function getScopes() {
     $webmodules = findModulesByClass('core\MenuModule');
     $tmpmenu = array();
     $tmpmenu['manage']=array('data'=> array('Управление',1,'oi oi-dashboard'), 'islink' => false, 'submenu' => array());
     $tmpmenu['settings']=array('data'=> array('Настройки',2,'oi oi-wrench'), 'islink' => false, 'submenu' => array());
     $tmpmenu['cdr']=array('data'=> array('Журналы',3,'oi oi-calendar'), 'islink' => false, 'submenu' => array());
//   $tmpmenu['help']=array('data'=> array('Справка',4,'oi oi-book'), 'islink' => false, 'submenu' => array());
     $maxpath=0;
     foreach($webmodules as $module) {
       $path = $module['location'];
       $moduleclass = $module['class'];
       $item = $moduleclass::getMenu();
       $mp = substr_count($path, '/');
       if($mp>$maxpath) $maxpath=$mp;
       if($item) $tmpmenu[$path]=array('data' => $item, 'islink' => method_exists($moduleclass, 'render'), 'submenu' => array());
     }
     uasort($tmpmenu, 'menucmp');
     $menu = array();
     $submenu = &$menu;
     $base = 'oi\' style=\'width: 2rem; text-align: center; box-sizing: content-box; background: url("data:image/svg+xml;utf8,<svg xmlns=\\"http://www.w3.org/2000/svg\\" xmlns:xlink=\\"http://www.w3.org/1999/xlink\\" version=\\"1.1\\" width=\\"40\\" height=\\"30\\"><text x=\\"0\\" y=\\"18\\">%s</text></svg>"); height: 1rem; background-size: %s;\'';
     for($level=0;$level<=$maxpath; $level++) {
       foreach($tmpmenu as $location => $item) {
         if($level==substr_count($location, '/')) {
           unset($submenu);
           if($level>0) {
             $loc=explode('/',$location);
             array_pop($loc);
             $loc=implode('/',$loc);
             if(isset($tmpmenu[$loc])&&isset($tmpmenu[$loc]['submenu'])) {
               $submenu = &$tmpmenu[$loc]['submenu'];
             } else {
               $submenu = false;
             }
           } else {
             $submenu = &$menu;
           }
           if(is_array($submenu)) {
             if((!$item['islink'])||self::checkScope($location)) self::addMenu($submenu,$location, isset($item['data'][2])?$item['data'][2]:sprintf($base,mb_strtoupper(mb_substr($item['data'][0],0,3)),'100%'), $item['data'][0], $tmpmenu[$location]['submenu']);
           }
         }
       }
     }
     return $menu;
  }

  public function json() {
    global $permissions;
    $zonesmodule=getModuleByClass('core\SecZones');
    if($zonesmodule) $zonesmodule->getCurrentSeczones();
    $result = array();
    switch($_GET['json']) {
      case "scopes": {
        $scopes = self::getScopes();
        $result['scopes']=$scopes;
      } break;
      case "role-get": {
        $role = self::getRole($_GET['role']);
        if(!isset($role['id'])) {
          $role['id']=$_GET['role'];
          $role['title']='';
        }
        if($zonesmodule&&!self::checkZones()) {
          $role['zones']=$zonesmodule->getObjectSeczones('security_role', $role['id']);
        }
        $result['readonly']=!self::checkEffectivePriv('security_role', $role['id'], 'security_writer');
        if(self::checkEffectivePriv('security_role', $role['id'], 'security_reader')) $result['role']=$role;
      } break;
      case "role-set": {
        if(isset($_POST['id'])&&self::checkEffectivePriv('security_role', $_POST['id'], 'security_writer')) {
          $reader = new \ExtenReader();
          $data = $reader->readFile('/etc/asterisk/manager.conf');
          $comments = $reader->readComments('/etc/asterisk/manager.conf');
          $writer = new \ExtenWriter();
          $roles = self::getRoles();
          $perm = self::getPermissions($_SESSION['login']);
          $rights = self::expandPrivs($_POST['privs']);
          if(isset($_POST['orig_id'])&&($_POST['orig_id']!='')&&($_POST['orig_id']!=$_POST['id'])) { //rename
            if($perm['role']==$_POST['orig_id']) {
              $result['id']=';self';
              break;
            }
            if(isset($roles[$_POST['id']])) {
              $result['id']=';exists';
              break;
            }
            if($zonesmodule&&empty($permissions['zones'])) {
              foreach($zonesmodule->getObjectSeczones('security_role', $_POST['orig_id']) as $zone) {
                 $zonesmodule->removeSeczoneObject($zone, 'security_role', $_POST['orig_id']);
              }
            }
            $role_cnt=self::getDB('role_persist', 'count');
            for($i=1; $i<=$role_cnt; $i++) {
              $role_id=self::getDB('role_persist', 'role_'.$i.'/id');
              if($role_id==$_POST['orig_id']) {
                self::setDB('role_persist', 'role_'.$i.'/id', $_POST['id']);
                break;
              }
            }
            foreach($data as $key => $entry) {
              if(isset($entry[';secret'])&&isset($entry[';role'])) {
                if($entry[';role']==$_POST['orig_id']) {
                  self::setSectionValue($data, $key, ';role', $_POST['id']);
                  if($rights) {
                    self::setSectionValue($data, $key, ';read', implode(',',$rights['read']));
                    self::setSectionValue($data, $key, ';write', implode(',',$rights['write']));
                  }
                }
              }
            }
          }
          if($perm['role']==$_POST['id']) {
            $result['id']=';self';
            break;
          }
          if((!isset($_POST['orig_id']))||$_POST['orig_id']=='') { //new
            if(isset($roles[$_POST['id']])) {
              $result['id']=';exists';
              break;
            } else {
              $role_cnt=self::getDB('role_persist', 'count');
              $role_cnt++;
              self::setDB('role_persist', 'role_'.$role_cnt.'/id',$_POST['id']);
              self::setDB('role_persist', 'count', $role_cnt);
              if($zonesmodule&&!empty($permissions['zones'])) {
                $eprivs = $zonesmodule->getCurrentPrivs('security_role', $_POST['id']);
                $zone = isset($eprivs['security_writer'])?$eprivs['security_writer']:false;
                if(!$zone) $zone = isset($eprivs['security_reader'])?$eprivs['security_reader']:false;
                if($zone) {
                  $zonesmodule->addSeczoneObject($zone, 'security_role', $_POST['id']);
                } else {
                  $result['id']=';deny';
                  break;
                }
              }
            }
          } else {
            foreach($data as $key => $entry) {
              if(isset($entry[';secret'])&&isset($entry[';role'])) {
                if($entry[';role']==$_POST['id']) {
                  if($rights) {
                    self::setSectionValue($data, $key, ';read', implode(',',$rights['read']));
                    self::setSectionValue($data, $key, ';write', implode(',',$rights['write']));
                  }
                }
              }
            }
          }
          if($zonesmodule&&empty($permissions['zones'])) {
            $zones = $zonesmodule->getObjectSeczones('security_role', $_POST['id']);
            foreach($zones as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'security_role', $_POST['id']);
            }
            if(isset($_POST['zones'])) foreach($_POST['zones'] as $zone) {
              $zonesmodule->addSeczoneObject($zone, 'security_role', $_POST['id']);
            }
          }
          $role_cnt=self::getDB('role_persist', 'count');
          for($i=1; $i<=$role_cnt; $i++) {
            $role_id=self::getDB('role_persist', 'role_'.$i.'/id');
            if($role_id==$_POST['id']) {
              self::setDB('role_persist', 'role_'.$i.'/title', $_POST['title']);
              self::deltreeDB('role_persist/role_'.$i.'/scope');
              self::deltreeDB('role_persist/role_'.$i.'/privs');
              self::setDB('role_persist', 'role_'.$i.'/privs/count', count($_POST['privs']));
              foreach($_POST['privs'] as $k => $priv) {
                self::setDB('role_persist', 'role_'.$i.'/privs/priv_'.($k+1), $priv);
              }
              self::setDB('role_persist', 'role_'.$i.'/scope/count', count($_POST['scope']));
              foreach($_POST['scope'] as $k => $scope) {
                self::setDB('role_persist', 'role_'.$i.'/scope/scope_'.($k+1), $scope);
              }
              break;
            }
          }
          $writer->comments=$comments;
          file_put_contents('/etc/asterisk/manager.conf', $writer->writeToString($data));
          $result['id']=$_POST['id'];
          self::reloadConfig();
        } else {
          $result['id']=';deny';
        }
      } break;
      case "role-remove": {
        if(isset($_GET['id'])&&self::checkEffectivePriv('security_role', $_GET['id'], 'security_writer')) {
          $result['id']='';
          $reader = new \ExtenReader();
          $data = $reader->readFile('/etc/asterisk/manager.conf');
          $zonesmodule=getModuleByClass('core\SecZones');
          if(self::getRole($_SESSION['login'])==$_GET['id']) {
            $result['id']=';self';
          } else {
            $canremove=true;
            foreach($data as $key => $entry) {
              if(isset($entry[';secret'])&&isset($entry[';role'])) {
                if($entry[';role']==$_GET['id']) {
                  $canremove=false;
                }
              }
            }
            if($canremove) {
              if($zonesmodule) {
                foreach($zonesmodule->getObjectSeczones('security_role', $_GET['id']) as $zone) {
                  $zonesmodule->removeSeczoneObject($zone, 'security_role', $_GET['id']);
                }
              }
              $role_cnt=self::getDB('role_persist', 'count');
              for($i=1; $i<=$role_cnt; $i++) {
                $role_id=self::getDB('role_persist', 'role_'.$i.'/id');
                if($role_id==$_GET['id']) {
                  self::deltreeDB('role_persist/role_'.$i);
                  for($j=$i+1; $j<=$role_cnt; $j++) {
                    self::setDB('role_persist', 'role_'.($j-1).'/id', self::getDB('role_persist', 'role_'.$j.'/id'));
                    self::setDB('role_persist', 'role_'.($j-1).'/title', self::getDB('role_persist', 'role_'.$j.'/title'));
                    $privs_count=getDB('role_persist', 'role_'.$j.'/privs/count');
                    self::setDB('role_persist', 'role_'.($j-1).'/privs/count', $privs_count);
                    for($k=1; $k<=$privs_count; $k++) {
                      self::setDB('role_persist', 'role_'.($j-1).'/privs/priv_'.$k, self::getDB('role_persist', 'role_'.$j.'/privs/priv_'.$k));
                    }
                    $scope_count=self::getDB('role_persist', 'role_'.$j.'/scope/count');
                    self::setDB('role_persist', 'role_'.($j-1).'/scope/count', $scope_count);
                    for($k=1; $k<=$scope_count; $k++) {
                      self::setDB('role_persist', 'role_'.($j-1).'/scope/scope_'.$k, self::getDB('role_persist', 'role_'.$j.'/scope/scope_'.$k));
                    }
                  }
                  self::deltreeDB('role_persist/role_'.$role_cnt);
                  self::setDB('role_persist', 'count', $role_cnt-1);
                  break;
                }
              }
            } else {
              $result['id']=';assigned';
            }
          }
        } else {
          $result['id']=';deny';
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
    <script>
      var role_id='<?php echo @$_GET['id']; ?>';
      var roles=[];
      function updateRoles() {
        $.getJSON('/<?=$location?>',{json: 'roles'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.roles.length) {
            for(var i = 0; i < data.roles.length; i++) {
              if(data.roles[i].id==role_id) hasactive=true;
              if(data.roles[i].title=='') {
                switch(data.roles[i].id) {
                  case 'full_control': data.roles[i].title='Полный доступ'; break;
                  case 'admin': data.roles[i].title='Администратор'; break;
                  case 'technician': data.roles[i].title='Проектировщик'; break;
                  case 'operator': data.roles[i].title='Оператор'; break;
                  case 'agent': data.roles[i].title='Агент'; break;
                  case 'manager': data.roles[i].title='Руководитель'; break;
                }
              }
              items.push({id: data.roles[i].id, title: data.roles[i].title, active: data.roles[i].id==role_id});
            }
          };
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            window.history.pushState(role_id, $('title').html(), '/<?=$location?>');
            role_id='';
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            if(data.roles.length>0) loadRole(data.roles[0].id);
          } else {
            loadRole(role_id);
          }
        });
      }

      function updateScopes() {
        $.getJSON('/<?=$location?>',{json: 'scopes'}).done(function(data) {
          var hasactive=false;
          card.setValue({scope: {value: data.scopes, clean: true}});
          updateRoles();
        });
      }

      function loadRole(role) {
        $.getJSON('/<?=$location?>',{json: 'role-get', role: role}).done(function(data) {
          console.log(data.role);
          rightsidebar_activate('#sidebarRightCollapse', role);
          rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
          var props = $('#role-data');
          role_id=data.role.id;
          switch(data.role.id) {
            case 'full_control': data.role.title='Полный доступ'; break;
            case 'admin': data.role.title='Администратор'; break;
            case 'technician': data.role.title='Проектировщик'; break;
            case 'operator': data.role.title='Оператор'; break;
            case 'agent': data.role.title='Агент'; break;
            case 'manager': data.role.title='Руководитель'; break;
          }
          data.role.name=data.role.id;
          data.role.desc=data.role.title;
          data.role.privs={uncheck: true, value: data.role.privs};
          data.role.scope={uncheck: true, value: data.role.scope};
          card.setValue(data.role);
          window.history.pushState(role_id, $('title').html(), '/<?=$location?>?id='+role_id);
          card.show();
          if(data.readonly) card.disable(); else checkRole();
        });
      }

      function checkRole() {
        var candel=true;
        switch(role_id) {
          case '':
          case 'full_control':
          case 'admin':
          case 'technician':
          case 'operator':
          case 'agent':
          case 'manager': {
            candel=false;
          } break;
        }
        switch(card.getValue().name) {
          case 'full_control':
          case 'admin':
          case 'technician':
          case 'operator':
          case 'agent':
          case 'manager': {
            card.disable();
            card.node.querySelector('#name').widget.enable();
            sidebar_apply(null);
            rightsidebar_init('#sidebarRightCollapse', null, (role_id=='')?null:sbadd, sbselect);
          } break;
          default: {
            card.enable();
            sidebar_apply(sbapply);
            rightsidebar_init('#sidebarRightCollapse', (candel)?sbdel:null, (role_id=='')?null:sbadd, sbselect);
          }
        }
      }

      function addRole() {
        role_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        var data = {};
        data.name='new_role';
        data.desc='Новый профиль безопасности';
        data.privs={uncheck: true, value: []};
        data.scope={uncheck: true, value: []};
        card.setValue(data);
        card.show();
        checkRole();
      }

      function removeRole() {
        showdialog('Удаление профиля безопасности','Вы уверены что действительно хотите удалить профиль безопасности системы?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = {};
            data.json = 'role-remove';
            data.id = role_id;
            $.getJSON('/<?=$location?>', data).done(function(data) {
              if(data.id[0]==';') {
                switch(data.id) {
                  case ";deny": showalert('danger','Доступ запрещён'); break;
                  case ";noexists": showalert('danger','Профиля безопасности с таким идентификатором не существует'); break;
                  case ";assigned": showalert('danger','Нельзя удалить профиль безопасности назначеный пользователю системы'); break;
                }
              } else {
                showalert('success','Профиль безопасности системы успешно удален');
                role_id='';
                updateRoles();
              }
              role_id='';
            });
          }
        });
      }

      function sendRoleData() {
        var data = card.getValue();
        data.orig_id = role_id;
        data.id = data.name;
        data.title = data.desc;
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=role-set', dataType: 'json', data: data}).done(function(data) {
          if(data.id[0]==';') {
            switch(data.id) {
              case ";deny": showalert('danger','Доступ запрещён'); break;
              case ";exists": showalert('danger','Профиль безопасности с таким идентификатором уже существует'); break;
              case ";self": showalert('danger','Невозможно изменить профиль безопасности текущего пользователя'); break;
            }
          } else {
            showalert('success','Профиль безопасности успешно изменен');
            role_id=data.id;
            updateRoles();
          }
        });
      }

      function sendRole() {
        var proceed = false;
        var data = card.getValue();
        var canrename=true;
        switch(role_id) {
          case '':
          case 'full_control':
          case 'admin':
          case 'technician':
          case 'operator':
          case 'agent':
          case 'manager': {
            canrename=false;
          } break;
        }
        data.orig_id = role_id;
        data.id = data.name;
        if(data.id=='') {
          showalert('warning','Не задан идентификатор профиля');
          return false;
        }
        if((data.orig_id!='')&&(data.id!=data.orig_id)) {
          showdialog('Идентификатор профиля безопасности изменен','Выберите действие с профилем безопасности:',"warning",canrename?['Rename','Copy', 'Cancel']:['Copy', 'Cancel'],function(e) {
            if(e=='Rename') {
              proceed=true;
            }
            if(e=='Copy') {
              proceed=true;
              role_id='';
            }
            if(proceed) {
              sendRoleData();
            }
          });
        } else {
          proceed=true;
        }
        if(proceed) {
          sendRoleData();
        }
      }

      function sbselect(e, item) {
        loadRole(item);
      }
            
<?php
  if(self::checkPriv('security_writer')) {
?>

      function sbadd(e) {
        addRole();
      }

      function sbapply(e) {
        sendRole();
      }
         
      function sbdel(e) {
        removeRole();
      }

<?php
  } else {
?>

    var sbadd=null;
    var sbapply=null;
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
        obj = new widgets.input(card, {id: 'name', pattern: '[a-zA-Z0-9_-]+', placeholder: 'unique_id'}, "Наименование профиля безопасности", "Уникальный идентификатор профиля безопасности в системе");
        obj.onInput=checkRole;
        obj = new widgets.input(card, {id: 'desc'}, "Отображаемое имя");
<?php
        if(findModuleByPath('settings/security/seczones')) {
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
        var subcard = new widgets.section(card,null);
        subcard.node.classList.add('row');
        var scope_cont = new widgets.columns(subcard,2);
        obj = new widgets.tree(scope_cont, {id: 'scope', checkbox: true}, "Область видимости профиля безопасности", "Область видимости ограничивает набор привилегий указанными частями графического интерфейса. Например - изменение настроек только учетных записей SIP.<br>Если область видимости не задана, доступ предоставляется ко всем загруженным модулям в зависимости от набора привилегий.");
        var security_cont = new widgets.columns(subcard,2);
        var cont = null;
        obj = new widgets.list(security_cont, {id: 'privs', checkbox: true}, "Набор привилегий безопасности", "Задаёт набор привилегий доступных пользователю");
<?php
            $privs = array_keys(self::$internal_priveleges);
            foreach($privs as $info) {
              switch($info) {
                case "system_info": {
                  $name='Состояние системы';
                } break;
                case "system_control": {
                  $name='Управление системой';
                } break;
                case "settings_reader": {
                  $name='Чтение настроек';
                } break;
                case "settings_writer": {
                  $name='Изменение настроек';
                } break;
                case "dialplan_reader": {
                  $name='Чтение диалплана';
                } break;
                case "dialplan_writer": {
                  $name='Изменение диалплана';
                } break;
                case "invoke_commands": {
                  $name='Вызов команд из сценария (AGI)';
                } break;
                case "realtime": {
                  $name='Получение событий в реальном времени';
                } break;
                case "security_reader": {
                  $name='Чтение настроек безопасности';
                } break;
                case "security_writer": {
                  $name='Изменение настроек безопасности';
                } break;
                case "dialing": {
                  $name='Осуществление вызовов';
                } break;
                case "message": {
                  $name='Отправка сообщений';
                } break;
                case "cdr": {
                  $name='Чтение журналов';
                } break;
                case "debug": {
                  $name='Диагностика работы системы';
                } break;
                case "agent": {
                  $name='Управление очередью вызовов';
                } break;
                default: {
                  $name=$info;
                }
              }
              printf('obj.setValue([{id: "%s", text: "%s"}]);', $info, $name);
            }
  if(!self::checkPriv('security_writer')) {
?>
       card.disable();
<?php
  }
?>
        card.hide();
        updateScopes();
      });
    </script>
    <?php
  }

  public function render() {
    ?>
    <?php
  }

}

?>