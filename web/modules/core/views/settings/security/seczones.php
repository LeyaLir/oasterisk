<?php

namespace core\views\settings\security\seczones;

class Module {

  public function register() {
    $result = array("path" => 'settings/security/seczones', "menu" => array("Зоны безопасности", 3, "oi oi-magnifying-glass"), "namespace" => 'settings/security');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= checkPriv('security_reader');
    if(isset($permissions['zones'])&&count($permissions['zones'])) $result = false;
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function json() {
    global $permissions;
    $result = array();
    switch($_GET['json']) {
      case "seczones": {
        $zonesmodule=getmoduleByNameSpace('core/seczones');
        if($zonesmodule) {
          $result['zones']=array();
          foreach($zonesmodule->getSeczones() as $zone => $name) {
            $result['zones'][]=array('id' => $zone, 'title' => $name);
          }
        }
      } break;
      case "seczone-get": {
        $zonesmodule=getmoduleByNameSpace('core/seczones');
        if($zonesmodule) {
          $result['zone']=$zonesmodule->getSeczone($_GET['seczone']);
          $result['classes'] = array();
          $classes = $zonesmodule->getSeczoneClasses();
          foreach($classes as $zoneclass) {
            $result['classes']['zone_'.$zoneclass['class']]=array();
            $objects = $zonesmodule->getSeczoneObjects($_GET['seczone'], $zoneclass['class']);
            foreach($objects as $object_id => $object_name) {
              $result['classes']['zone_'.$zoneclass['class']][] = array('id' => $object_id, 'text' => $object_name);
            }
          }
        }
      } break;
      case "seczone-set": {
        if(isset($_GET['id'])&&in_array('security_writer', $permissions['privs'])) {
          $zonesmodule=getmoduleByNameSpace('core/seczones');
          if($zonesmodule) {
            $result['zone']=$zonesmodule->setSeczone(isset($_GET['orig_id'])?$_GET['orig_id']:null, $_GET['id'], $_GET['title'], $_GET['privs']);
          }
        }
      } break;
      case "seczone-remove": {
        if(isset($_GET['id'])&&in_array('security_writer', $permissions['privs'])) {
          $zonesmodule=getmoduleByNameSpace('core/seczones');
          if($zonesmodule) {
            $result['zone']=$zonesmodule->removeSeczone($_GET['id']);
          }
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $internal_priveleges;
    global $permissions;
    global $location;
    ?>
    <script>
      var seczone_id='<?php echo (isset($_GET['id'])?$_GET['id']:"null"); ?>';
      var card = null;
      var dummyclasses = {};

      function updateseczones() {
        $.getJSON('/<?=$location?>',{json: 'seczones'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.zones.length) {
            for(var i = 0; i < data.zones.length; i++) {
              if(data.zones[i].id==seczone_id) hasactive=true;
              items.push({id: data.zones[i].id, title: data.zones[i].title, active: data.zones[i].id==seczone_id});
            }
          };
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            window.history.pushState(seczone_id, $('title').html(), '/<?=$location?>');
            seczone_id='';
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            if(data.zones.length>0) loadseczone(data.zones[0].id);
          } else {
            loadseczone(seczone_id);
          }
        });
      }

      function loadseczone(seczone) {
        $.getJSON('/<?=$location?>',{json: 'seczone-get', seczone: seczone}).done(function(data) {
          rightsidebar_activate('#sidebarRightCollapse', seczone);
          rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
          sidebar_apply(sbapply);
          seczone_id=data.zone.id;
          data.zone.name=data.zone.id;
          data.zone.desc=data.zone.title;
          delete data.zone.id;
          card.setValue(data.zone);
          for(zoneclass in data.classes) {
            if(data.classes[zoneclass].length==0) {
              card.node.querySelector('#'+zoneclass).parentNode.parentNode.parentNode.parentNode.widget.hide();
            } else {
              data.classes[zoneclass] = {clean: true, value: data.classes[zoneclass]};
              card.node.querySelector('#'+zoneclass).parentNode.parentNode.parentNode.parentNode.widget.show();
            }
          }
          card.setValue(data.classes);
<?php
  if(!in_array('security_writer', $permissions['privs'])) {
?>
          card.disable();
<?php
  }
?>
          window.history.pushState(seczone_id, $('title').html(), '/<?=$location?>?id='+seczone_id);
          card.show();
        });
      }

      function addseczone() {
        seczone_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        card.setValue({name: 'new_seczone', desc: 'Новая зона безопасности'});
        card.setValue(dummyclasses);
        for(zoneclass in dummyclasses) {
          card.node.querySelector('#'+zoneclass).parentNode.parentNode.parentNode.parentNode.widget.hide();
        }
        card.show();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removeseczone() {
        showdialog('Удаление зоны безопасности','Вы уверены что действительно хотите удалить зону безопасности?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = {};
            data.json = 'seczone-remove';
            data.id = seczone_id;
            $.getJSON('/<?=$location?>', data).done(function(data) {
              if(data.zone[0]==';') {
                switch(data.zone) {
                  case ";noexists": showalert('danger','Зоны безопасности с таким идентификатором не существует'); break;
                }
              } else {
                showalert('success','Зона безопасности успешно удалена');
                seczone_id='';
                updateseczones();
              }
              seczone_id='';
            });
          }
        });
      }

      function sendseczoneData() {
        var data = {};
        data=card.getValue();
        data.orig_id = seczone_id;
        data.id = data.name;
        data.title = data.desc;
        $.ajax({ type: 'GET', url: '/<?=$location?>?json=seczone-set', dataType: 'json', data: data}).done(function(data) {
          if(data.zone[0]==';') {
            switch(data.zone) {
              case ";exists": showalert('danger','Зона безопасности с таким идентификатором уже существует'); break;
            }
          } else {
            showalert('success','Зона безопасности успешно изменена');
            seczone_id=data.zone;
            updateseczones();
          }
        });
      }
 
      function sendseczone() {
        var proceed = false;
        var data = {};
        data=card.getValue();
        data.orig_id = seczone_id;
        data.id = data.name;
        if(data.id=='') {
          showalert('warning','Не задан идентификатор зоны');
          return false;
        }
        if((data.orig_id!='')&&(data.id!=data.orig_id)) {
          showdialog('Идентификатор зоны безопасности изменен','Выберите действие с зоной безопасности:',"warning",['Rename','Copy', 'Cancel'],function(e) {
            if(e=='Rename') {
              proceed=true;
            }
            if(e=='Copy') {
              proceed=true;
              seczone_id='';
            }
            if(proceed) {
              sendseczoneData();
            }
          });
        } else {
          proceed=true;
        }
        if(proceed) {
          sendseczoneData();
        }
      }

      function sbselect(e, item) {
        loadseczone(item);
      }

<?php
  if(in_array('security_writer', $permissions['privs'])) {
?>

      function sbadd(e) {
        addseczone();
      }

      function sbapply(e) {
        sendseczone();
      }

      function sbdel(e) {
        removeseczone();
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
        obj = new widgets.input(card, {id: 'desc'}, "Отображаемое имя", "Наименование зоны безопасности");
        obj = new widgets.input(card, {id: 'name', pattern: '[a-zA-Z0-9_-]+', placeholder: 'unique_id'}, "Идентификатор", "Уникальный идентификатор профиля безопасности в системе");
        var subcard = new widgets.section(card,null);
        subcard.node.classList.add('row');
        var objects_cont = new widgets.columns(subcard,2);
        var security_cont = new widgets.columns(subcard,2);
        var cont = null;
        obj = new widgets.list(security_cont, {id: 'privs', checkbox: true}, "Набор привилегий безопасности", "Задаёт набор привилегий для объектов, включенных в зону безопасности.<br>Если привилегии не назначены, набор привилегий наследуется исходя из текущих привилегий профиля безопасности.");
<?php
            $zonesmodule=getmoduleByNameSpace('core/seczones');
            if($zonesmodule) {
              $classes = $zonesmodule->getSeczoneClasses();
              foreach($classes as $zoneclass) {
                printf('dummyclasses.zone_%s = [];', $zoneclass['class']);
                printf('cont = new widgets.section(objects_cont, null, "%s");', $zoneclass['name']);
                printf('new widgets.list(cont, {id: "zone_%s"});', $zoneclass['class']);
              }
            }
            $privs = array_keys($internal_priveleges);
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
                  $name='Чтение логики вызовов';
                } break;
                case "dialplan_writer": {
                  $name='Изменение логики вызовов';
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
  if(!in_array('security_writer', $permissions['privs'])) {
?>
       card.disable();
<?php
  }
?>
        card.hide();
        updateseczones();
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