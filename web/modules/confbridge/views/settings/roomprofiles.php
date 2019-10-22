<?php

namespace confbridge\views\settings\roomprofiles;

class Module {

  public function register() {
    $result = array("path" => 'settings/roomprofiles', "menu" => array("Профили конф.-комнат", 6, "oi oi-layers"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= in_array('settings_reader', $permissions['privs']);
    $result &= checkLicense('oasterisk-confbridge');
    return $result;
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "get-sounds": {
        $sounds=getModuleByNameSpace('core/sounds');
        $result['sounds']=array();
        foreach($sounds->get() as $v => $dummy) {
          $result['sounds'][] = array('id' => $v, 'text' => $v);
        }
      } break;
      case "get-contexts": {
        $dialplan=getModuleByNameSpace('core/dialplan');
        $result['contexts']=array();
        foreach($dialplan->getContexts() as $v) {
          $result['contexts'][] = array('id' => $v['id'], 'text' => $v['title']);
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
    <script>
      var sound_data = [];
      var context_data = [];

      $(function () {
        $.getJSON('/<?=$location?>',{json: 'get-sounds'}).done(function(sounds) {
          sound_data.splice(0);
          sound_data.push.apply(sound_data,{id: '', text: 'Не указано'});
          sound_data.push.apply(sound_data,sounds.sounds);
        });
        $.getJSON('/<?=$location?>',{json: 'get-contexts'}).done(function(contexts) {
          context_data.splice(0);
          context_data.push.apply(context_data,contexts.contexts);
        });
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();
      });
     </script>
    <?php
  }

}

?>
