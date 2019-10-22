<?php

namespace core\views\settings\security\users;

class Module {

  public function register() {
    $result = array("path" => 'settings/security/users', "menu" => array("Пользователи", 1, "oi oi-key"), "namespace" => 'settings/security');
    return $result;
  }

  public function mask2cidr($mask){
    $long = ip2long($mask);
    $base = ip2long('255.255.255.255');
    return 32-log(($long ^ $base)+1,2);
  }
  
  public function check($write = false) {
    $result = true;
    $result &= checkPriv('security_reader');
    $result &= checkLicense('oasterisk-core');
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

  public function json() {
    global $permissions;
    $result = array();
    switch($_GET['json']) {
      case "users": {
        $reader = new \Piwik\Ini\ExtenReader();
        $data = $reader->readFile('/etc/asterisk/manager.conf');
        $comments = $reader->readComments('/etc/asterisk/manager.conf');
        $result['users']=array();
        foreach($data as $k => $v) {
          if(isset($v[';secret'])) { 
            $profiledata = getPermissions($k);
            if(checkEffectivePriv('security_role', $profiledata['role'], 'security_reader')) {
              $profile = array();
              $profile['id'] = $k;
              $profile['title'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
              $result['users'][]=$profile;
            }
          }
        }
      } break;
      case "user-get": {
        $profle = array();
        $reader = new \Piwik\Ini\ExtenReader();
        $data = $reader->readFile('/etc/asterisk/manager.conf');
        $comments = $reader->readComments('/etc/asterisk/manager.conf');
        $result['user']=array();
        if(isset($data[$_GET['user']])) {
          $k=$_GET['user'];
          $v = $data[$k];
          $profile = getPermissions($k);
          if(checkEffectivePriv('security_role', $profile['role'], 'security_reader')) {
            $profile['id'] = $k;
            $profile['secret'] = self::getValue($v, ';secret', '');
            $profile['inform'] = (self::getValue($v, ';displayconnects', 'no')=='yes');
            $profile['multiple'] = (self::getValue($v, ';allowmultiplelogin', 'yes')=='yes');
            $permit = self::getValue($v, ';permit', array());
            if(!is_array($permit)) $permit=array($permit);
            foreach($permit as $key => $val) {
              $parts = explode('/', $val);
              if(strpos($parts[1],'.')!==false) $parts[1]=self::mask2cidr($parts[1]);
              $permit[$key] = implode($parts,'/');
            }
            $profile['allow'] = $permit;
            $profile['title'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
            $result['user']=$profile;
            $result['readonly']=!checkEffectivePriv('security_role', $profile['role'], 'security_writer');
          }
        }
      } break;
      case "user-set": {
        if(isset($_GET['id'])) {
          $profiledata = getPermissions($_GET['id']);
          if(checkEffectivePriv('security_role', $profiledata['role'], 'security_writer')&&
             (!isset($_GET['role'])||
              (isset($_GET['role'])&&checkEffectivePriv('security_role', $_GET['role'], 'security_writer'))
             )
            ) {
            $reader = new \Piwik\Ini\ExtenReader();
            $data = $reader->readFile('/etc/asterisk/manager.conf');
            $comments = $reader->readComments('/etc/asterisk/manager.conf');
            $writer = new \Piwik\Ini\ExtenWriter();
            if(isset($_GET['orig_id'])&&($_GET['orig_id']!='')&&($_GET['orig_id']!=$_GET['id'])) {
              if(isset($data[$_GET['id']])) {
                $result['id']=';exists';
                break;
              }
              if(isset($data[$_GET['orig_id']]))
                unset($data[$_GET['orig_id']]);
            }
            if((!isset($_GET['orig_id']))||$_GET['orig_id']=='') {
              if(isset($data[$_GET['id']])) {
                $result['id']=';exists';
                break;
              } else {
                $data[$_GET['id']]=array();
              }
            }
            if(isset($_GET['allow'])) {
              self::setSectionValue($data, $_GET['id'], ';deny', array('0.0.0.0/0'));
              self::setSectionValue($data, $_GET['id'], ';permit', $_GET['allow']); 
            } else {
              self::setSectionValue($data, $_GET['id'], ';deny', array());
              self::setSectionValue($data, $_GET['id'], ';permit', array());
            }
            if(isset($_GET['secret'])&&strlen($_GET['secret'])) {
              self::setSectionValue($data, $_GET['id'], ';secret', $_GET['secret']);
            } else {
              $result['id']=';nopwd';
              break;
            }
            if(isset($_GET['role'])) {
              if(($_SESSION['login']==$_GET['id'])&&($_GET['role']!=getPermissions($_GET['id'])['role'])) {
                $result['id']=';self';
                break;
              } else {
                self::setSectionValue($data, $_GET['id'], ';role', $_GET['role']);
                $role=getRole($_GET['role']);
                if($role) {
                  $rights=expandPrivs($role['privs']);
                  if($rights) {
                    self::setSectionValue($data, $_GET['id'], ';read', implode(',',$rights['read']));
                    self::setSectionValue($data, $_GET['id'], ';write', implode(',',$rights['write']));
                  }
                }
              }
            }
            if(isset($_GET['title'])) $comments[$_GET['id']][';title']=$_GET['title'];
            if(isset($_GET['inform'])) self::setSectionValue($data, $_GET['id'], ';displayconnects', ($_GET['inform']=='true')?'yes':'no');
            if(isset($_GET['multiple'])) self::setSectionValue($data, $_GET['id'], ';allowmultiplelogin', ($_GET['multiple']=='true')?'yes':'no');
            $writer->comments=$comments;
            file_put_contents('/etc/asterisk/manager.conf', $writer->writeToString($data));
            $result['id']=$_GET['id'];
            self::reloadConfig();
          } else {
            $result['id']=';deny';
          }
        }
      } break;
      case "user-remove": {
        if(isset($_GET['id'])) {
          $profiledata = getPermissions($_GET['id']);
          if(checkEffectivePriv('security_role', $profiledata['role'], 'security_writer')) {
            $result['id']='';
            $reader = new \Piwik\Ini\ExtenReader();
            $data = $reader->readFile('/etc/asterisk/manager.conf');
            if($_SESSION['login']==$_GET['id']) {
              $result['id']=';self';
            } else {
              if(isset($data[$_GET['id']])) {
                $k = $_GET['id'];
                $v = $data[$k];
                unset($data[$_GET['id']]);
                $result['id']=$k;
                $comments = $reader->readComments('/etc/asterisk/sip.conf');
                $writer = new \Piwik\Ini\ExtenWriter();
                $writer->comments=$comments;
                file_put_contents('/etc/asterisk/manager.conf', $writer->writeToString($data));
                self::reloadConfig();
              } else {
                $result['id']=';nonexists';
              }
            }
          } else {
            $result['id']=';deny';
          }
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $permissions;
    global $location;
    ?>
    <script>
      var user_id='<?php echo $_GET['id']; ?>';
      var roles=[];
      function updateUsers() {
        $.getJSON('/<?=$location?>',{json: 'users'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.users.length) {
            for(var i = 0; i < data.users.length; i++) {
              if(data.users[i].id==user_id) hasactive=true;
              items.push({id: data.users[i].id, title: data.users[i].title, active: data.users[i].id==user_id});
            }
          };
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            window.history.pushState(user_id, $('title').html(), '/<?=$location?>');
            user_id='';
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            if(data.users.length>0) loadUser(data.users[0].id);
          } else {
            loadUser(user_id);
          }
        });
      }

      function getRoles() {
        $.getJSON('/<?=$location?>',{json: 'roles'}).done(function(data) {
          roles=data.roles;
          for(var i=0; i<roles.length; i++) {
            if(roles[i].title=='') {
              switch(roles[i].id) {
                case 'full_control': roles[i].title='Полный доступ'; break;
                case 'admin': roles[i].title='Администратор'; break;
                case 'technician': roles[i].title='Проектировщик'; break;
                case 'operator': roles[i].title='Оператор'; break;
                case 'agent': roles[i].title='Агент'; break;
                case 'manager': roles[i].title='Руководитель'; break;
              }
            }
            roles[i]={id: roles[i].id, text: roles[i].title};
          }
          card.setValue({role: roles});
        });
      }

      function loadUser(user) {
        $.getJSON('/<?=$location?>',{json: 'user-get', user: user}).done(function(data) {
          rightsidebar_activate('#sidebarRightCollapse', user);
          rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
          sidebar_apply(sbapply);
          user_id=data.user.id;
          data.user.name=data.user.id;
          data.user.desc=data.user.title;
          data.user.allow={value: data.user.allow, clean: true};
          card.setValue(data.user);
          card.show();
          if(data.readonly) card.disable(); else card.enable();
          window.history.pushState(user_id, $('title').html(), '/<?=$location?>?id='+user_id);
          rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
        });
      }

      function addUser() {
        user_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        var data={name: 'new_user', desc: 'Новый пользователь', passwd: '', role: 'full_control', inform: false, multiple: true, allow: {value: ['127.0.0.1/32'], clean: true}};
        card.setValue(data);
        card.enable();
        card.show();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removeUser() {
        showdialog('Удаление пользователя','Вы уверены что действительно хотите удалить пользователя системы?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = {};
            data.json = 'user-remove';
            data.id = user_id;
            $.getJSON('/<?=$location?>', data).done(function(data) {
              if(data.id[0]==';') {
                switch(data.id) {
                  case ";deny": showalert('danger','Доступ запрещён'); break;
                  case ";noexists": showalert('danger','Пользователя системы с таким идентификатором не существует'); break;
                  case ";self": showalert('danger','Нельзя удалить самого себя'); break;
                }
              } else {
                showalert('success','Пользователь системы успешно удален');
                user_id=''
                updateUsers();
              }
              user_id='';
            });
          }
        });
      }

      function sendUserData() {
        var data = card.getValue();
        data.orig_id = user_id;
        data.id = data.name;
        data.title = data.desc;
        $.ajax({ type: 'GET', url: '/<?=$location?>?json=user-set', dataType: 'json', data: data}).done(function(data) {
          if(data.id[0]==';') {
            switch(data.id) {
              case ";deny": showalert('danger','Доступ запрещён'); break;
              case ";exists": showalert('danger','Пользователь системы с таким идентификатором уже существует'); break;
              case ";self": showalert('danger','Невозможно изменить права доступа текущего пользователя'); break;
              case ";nopwd": showalert('danger','Пароль пользователя системы не заполнен'); break;
            }
          } else {
            showalert('success','Пользователь системы успешно изменен');
            user_id=data.id;
            updateUsers();
          }
        });
      }
 
      function sendUser() {
        var proceed = false;
        var data = card.getValue();
        data.orig_id = user_id;
        data.id = data.name;
        if(data.id=='') {
          showalert('warning','Не задан логин пользователя');
          return false;
        }
        if((data.orig_id!='')&&(data.id!=data.orig_id)) {
          showdialog('Идентификатор пользователя системы изменен','Выберите действие с пользователем системы:',"warning",['Rename','Copy', 'Cancel'],function(e) {
            if(e=='Rename') {
              proceed=true;
            }
            if(e=='Copy') {
              proceed=true;
              user_id='';
            }
            if(proceed) {
              sendUserData();
            }
          });
        } else {
          proceed=true;
        }
        if(proceed) {
          sendUserData();
        }
      }

      function sbselect(e, item) {
        loadUser(item);
      }

<?php
  if(in_array('security_writer', $permissions['privs'])) {
?>

      function sbadd(e) {
        addUser();
      }

      function sbapply(e) {
        sendUser();
      }

      function sbdel(e) {
        removeUser();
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
        obj = new widgets.input(card, {id: 'name', pattern: '[a-zA-Z0-9_-]+', placeholder: 'unique_id'}, "Логин", "Уникальный идентификатор пользователя");
        obj = new widgets.input(card, {id: 'desc'}, "Отображаемое имя");
        obj = new widgets.input(card, {id: 'secret', password: true}, "Пароль пользователя");
        obj = new widgets.select(card, {id: 'role', search: false}, "Профиль безопасности");
        obj = new widgets.toggle(card, {single: true, id: 'inform', value: false}, "Уведомления о действиях пользователя");
        obj = new widgets.toggle(card, {single: true, id: 'multiple', value: false}, "Разрешить несколько сессий");
        obj = new widgets.iplist(card, {id: 'allow'}, "Разрешенные адреса", "Укажите адреса, с которых разрешен вход данному пользователю.");

<?php
  if(!checkPriv('security_writer')) {
?>
    card.disable();
<?php
  }
?>
        card.hide();
        getRoles();
        updateUsers();
      });
    </script>
    <?php
  }

  public function render() {
    $roommodules=getModulesByNameSpace('settings/security');
    foreach($roommodules as $module) {
      if($module->method_exists('dialogs')) $module->dialogs();
    }
    ?>
        <input type="password" hidden/>
    <?php
  }

}

?>