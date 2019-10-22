<?php

namespace core\views\settings\codecs;

class Module {

  public function register() {
    $result = array("path" => 'settings/codecs', "menu" => array("Параметры кодеков", 9, "oi oi-pulse"), "namespace" => 'core/codecs');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= checkPriv('settings_reader');
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function get($codec=null) {
    if(isset($codec))
      $result = null;
    else
      $result = array();
    $codecs = getModulesByNameSpace('core/codec');
    foreach($codecs as $module) {
      $info = $module->info();
      if(!isset($info['format'])) $info['format']=$info['class'];
      if(isset($codec)) {
         if($info['format']==$codec) $result=$info;
      } else $result[] = $info;
    }
    return $result;
  }

  private function hasClass(&$codecs, $class) {
    foreach($codecs as $codec) 
      if($codec['class']==$class) return true;
    return false;
  }

  public function getByClass($codec=null) {
    if(isset($codec))
      $result = null;
    else   
      $result = array();
    $codecs = getModulesByNameSpace('core/codec');
    foreach($codecs as $module) {
      $info = $module->info();
      $info['name'] = trim(preg_replace('/\(.*\)/','',$info['name']));
      if(isset($codec)) {
         if($info['class']==$codec) $result=$info;
      } else {
         if(!self::hasClass($result, $info['class'])) $result[] = $info;
      }
    }
    return $result;
  }

  public function json() {
    global $permissions;
    $result = array();
    switch($_GET['json']) {
      case "codec": {
        if(isset($_GET['class'])) {
          $codec = self::get($_GET['class']);
          if($codec) {
            $result['info']=$codec;
            $result['html']=$codec['codec']->render();
            $result['props']=$codec['codec']->getProp();
          }
        }
      } break;
      case "set": {
        $result['status']=false;
        if(isset($_GET['class'])&&isset($_GET['props'])&&in_array('settings_writer', $permissions['privs'])) {
          $codec = self::get($_GET['class']);
          if($codec) {
            $result['status']=$codec['codec']->setProp($_GET['props']);
          }
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $permissions;
    global $location;
    $codecs = self::get();
    ?>
    <script>
      var current_codec=null;
    
      function saveCodec(codec) {
        var props = $('#codec-properties input');
        var proplist = [];
        for(var i=0; i<props.length; i++) {
          if(props[i].id!='codec-name') {
            var val;
            if(props[i].type=='checkbox') val=$(props[i]).prop('checked');
            else val=$(props[i]).val();
            proplist.push({id: props[i].id, value: val});
          }
        }
        $.getJSON('/<?=$location?>',{json: 'set', class: codec, props: proplist}).done(function(data) {
          if(data.status) showalert('success','Параметры кодека успешно сохренены');
          else showalert('danger','Не удалось сохранить параметры кодека');
        });
      }

      function loadCodec(codec) {
        $.getJSON('/<?=$location?>',{json: 'codec', class: codec}).done(function(data) {
          rightsidebar_activate('#sidebarRightCollapse', codec);
          sidebar_apply(sbapply);
          current_codec=codec;
          var props = $('#codec-properties');
          props.html('<div class="form-group row"><label for="codec-name" class="col form-label">Наименование кодека</label><div class="col-12 col-md-7"><input class="form-control" type="text" value="'+data.info.name+'" id="codec-name" disabled></div></div>');
          props.append(data.html);
          for(var i=0; i<data.props.length; i++) {
            if((typeof data.props[i].value)=='boolean') {
              props.find('#'+data.props[i].id).prop('checked',data.props[i].value);
            } else {
              props.find('#'+data.props[i].id).val(data.props[i].value);
            }
          }
          props.find('[data-toggle="tooltip"]').tooltip();
          props.find('[data-toggle="popover"]').popover();
<?php
  if(!in_array('settings_writer', $permissions['privs'])) {
?>
          props.find('input').prop('disabled',true);
<?php
  }
?>
        });
      }

<?php
  if(in_array('settings_writer', $permissions['privs'])) {
?>

      function sbapply(e) {
        saveCodec(current_codec);
      }

<?php
  } else {
?>

    var sbapply=null;

<?php
  }
?>

      function sbselect(e, sel) {
        loadCodec(sel);
      }

      $(function () {
        $('#codec-list button:first-child').trigger('click');
        var items=[];
    <?php
      foreach($codecs as $codec) {
        if(method_exists($codec['codec'],'render')) printf("items.push({id: '%s', title: '%s'});\n",$codec['format'],$codec['name']);
      }
    ?> 
        rightsidebar_set('#sidebarRightCollapse', items);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
        sidebar_apply(null);
        if(items.length>0) {
          loadCodec(items[0].id);
        }
      })
    </script>
    <?php
  }

  public function render() {
   ?>
 <form>
  <div class="col" id='codec-properties'>
  </div>
 </form>
    <?php
  }

}

?>