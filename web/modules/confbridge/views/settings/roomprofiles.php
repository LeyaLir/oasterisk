<?php

namespace confbridge;

class RoomProfilesSettings extends \core\MenuModule {

  public static function getLocation() {
    return 'settings/roomprofiles';
  }

  public static function getMenu() {
    return array("Профили конф.-комнат", 6, "oi oi-layers");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-confbridge');
    return $result;
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "get-sounds": {
        $sounds=new \core\Sounds();
        $result['sounds']=array();
        foreach($sounds->get() as $v => $dummy) {
          $result['sounds'][] = array('id' => $v, 'text' => $v);
        }
      } break;
      case "get-contexts": {
        $dialplan=new \core\Dialplan();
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
