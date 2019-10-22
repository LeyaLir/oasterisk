<?php

namespace core\views\modules;

class Module {

  public function register() {
    $result = array("path" => 'manage/modules', "menu" => array("Управление модулями", 10, "oi oi-puzzle-piece"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= in_array('system_info', $permissions['privs']);
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public static function normalizeName($modulename) {
    $parts=explode('-',$modulename);
    $prefix='';
    switch($parts[0]) {
      case 'resource': $prefix='res_'; break;
      case 'application': $prefix='app_'; break;
      case 'function': $prefix='func_'; break;
      default: $prefix=$parts[0].'_';
    }
    return $prefix.$parts[1].'.so';
  }

  public function json() {
    global $permissions;
    global $modules;
    global $cache;
    global $ami;
    $result = array();
    switch($_GET['json']) {
      case "list": {
        $result['modules']['pbx']=$modules['pbx'];
        $result['modules']['channel']=$modules['channel'];
        $result['modules']['codec']=$modules['codec'];
        $result['modules']['format']=$modules['format'];
        $result['modules']['cdr']=$modules['cdr'];
        $result['modules']['cel']=$modules['cel'];
        $result['modules']['bridge']=$modules['bridge'];
        $result['modules']['resource']=$modules['resource'];
        $result['modules']['application']=$modules['application'];
        $result['modules']['function']=$modules['function'];
        $modulesettings = getModuleByNameSpace('settings/modules');
        $result['description']=$modulesettings->getModuleDesc();
      } break;
      case "load": {
        if(isset($_POST['module'])&&in_array('system_control', $permissions['privs'])) {
          $result['success']=false;
          $modulename=self::normalizeName($_POST['module']);
          $loadstate=$ami->send_request('ModuleLoad',array('Module' => $modulename, 'LoadType' => 'load'));
          $result['success']=($loadstate['Response']=='Success');
          $result['message']=$loadstate['Message'];
          if($result['success']) $cache->delete('modules');
        }
      } break;
      case "unload": {
        if(isset($_POST['module'])&&in_array('system_control', $permissions['privs'])) {
          $result['success']=false;
          $modulename=self::normalizeName($_POST['module']);
          $loadstate=$ami->send_request('ModuleLoad',array('Module' => $modulename, 'LoadType' => 'unload'));
          $result['success']=($loadstate['Response']=='Success');
          $result['message']=$loadstate['Message'];
          if($result['success']) $cache->delete('modules');
        }
      } break;
      case "reload": {
        if(isset($_POST['module'])&&in_array('system_control', $permissions['privs'])) {
          $result['success']=false;
          $modulename=self::normalizeName($_POST['module']);
          $loadstate=$ami->send_request('ModuleLoad',array('Module' => $modulename, 'LoadType' => 'reload'));
          $result['success']=($loadstate['Response']=='Success');
          $result['message']=$loadstate['Message'];
          if($result['success']) $cache->delete('modules');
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
      function mapSection(section) {
        switch(section) {
          case 'pbx': return 'Конфигурация платформы'; break;
          case 'channel': return 'Канальные драйверы'; break;
          case 'codec': return 'Аудио/Видео кодеки'; break;
          case 'format': return 'Форматы передачи данных RTP'; break;
          case 'cdr': return 'Детализация вызовов'; break;
          case 'cel': return 'Детализация событий звонка'; break;
          case 'bridge': return 'Объединение голосовых каналов'; break;
          case 'resource': return 'Разделяемые ресурсы'; break;
          case 'application': return 'Приложения логики управления'; break;
          case 'function': return 'Функции переменных логики управления'; break;
          default: return section;
        }
      }

      function mapModule(section, name, desc) {
        var result=name;
        if(typeof desc[section] != 'undefined') {
          if(typeof desc[section][name] != 'undefined') {
            result = desc[section][name];
          }
        }
        return result;
      }

      function updateModules() {
        $.getJSON('/<?=$location?>',{json: 'list'}).done(function(data) {
          $('#module-list').html('');
          var modules=$('<ul class="list-group d-inline-block cel-12 c-1 c-md-2 c-lg-3 c-xl-4 pr-3" id="confbridge-users-list"></ul>').appendTo($('#module-list'));
          for(section in data.modules) {
            sectiontitle=mapSection(section);
            var section_list = $('<li class="list-group-item virtual d-inline-block w-100 pl-0 pr-0"><div class="group-header">'+sectiontitle+'</div><ul class="list-group col-12 pr-0"></ul></li>').appendTo(modules).find('ul');
            for(module in data.modules[section]) {
              var item=$('<li class="small list-group-item pt-1 pb-1 ml-3 mr-3" style="transition: background-color 0.5s ease;" id="module-'+section+'-'+module+'">'+mapModule(section, module, data.description)+'</li>').appendTo(section_list);
              if(data.modules[section][module].loaded) {
                item.addClass('list-group-item-success');
              } else {
                item.addClass('list-group-item-danger');
              }
              var check=$('<div class="custom-control custom-checkbox float-right toggle small"><input type="checkbox" class="custom-control-input" id="'+section+'-'+module+'" onInput="event.preventDefault(); event.stopPropagation(); changeState(event.originalTarget); return false;"><label class="custom-control-label" for="'+section+'-'+module+'">&nbsp;</label><span class="bg"></span></div>').appendTo(item).find('input');
              check.prop('checked',data.modules[section][module].loaded);
<?php if(in_array('system_control', $permissions['privs'])) { ?>
              var reload=$('<button class="btn btn-light btn-xs float-right" onClick="reloadModule(\''+section+'-'+module+'\')"><span class="oi oi-reload"></span></button>').appendTo(item);
              if(!data.modules[section][module].loaded) reload.hide();
<?php } else { ?>
              check.prop('disabled',true);
<?php } ?>
            }
          }
        });
      }

      function loadModule(module) {
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=load', dataType: 'json', data:{module: module}}).done(function(data) {
          if(data.success) {
            showalert('success','Модуль успешно загружен');
            var amodule=$('#module-'+module);
            amodule.find('input').prop('checked',true);
            amodule.find('button').show();
            amodule.removeClass('list-group-item-danger').addClass('list-group-item-success');
          } else {
            $('#'+module).prop('checked',false);
            showalert('danger','Не удалось загрузить модуль:<br>'+data.message);
          }
        });
      }

      function unloadModule(module) {
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=unload', dataType: 'json', data:{module: module}}).done(function(data) {
          if(data.success) {
            showalert('success','Модуль успешно выгружен');
            var amodule=$('#module-'+module);
            amodule.find('input').prop('checked',false);
            amodule.find('button').hide();
            amodule.removeClass('list-group-item-success').addClass('list-group-item-danger');
          } else {
            $('#'+module).prop('checked',true);
            showalert('danger','Не удалось выгрузить модуль:<br>'+data.message);
          }
        });
      }
      function reloadModule(module) {
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=reload', dataType: 'json', data:{module: module}}).done(function(data) {
          if(data.success) {
            showalert('success','Конфигурация модуля успешно обновлена');
            updateModules();
          } else {
            showalert('danger','Не удалось обновить конфигурацию модуля:<br>'+data.message);
          }
        });
      }

      function changeState(obj) {
        if(obj.checked) {
          loadModule(obj.id);
        } else {
          unloadModule(obj.id);
        }
      }

      $(function () {
        updateModules();
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();
      });
    </script>
    <?php
  }

  public function render() {
    ?>
       <div class="form-group" style="margin-right: -1.5rem;">
        <div class="d-flex flex-wrap col-12 pl-1 pr-0" id="module-list">
        </div>
       </div>
    <?php
  }

}

?>