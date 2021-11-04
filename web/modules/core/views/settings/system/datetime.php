<?php

namespace core;

class DateTimeSettings extends \view\View {

  public static function getLocation() {
    return 'settings/system/datetime';
  }

  public static function getAPI() {
    return 'system/datetime';
  }

  public static function getViewLocation() {
    return 'system/datetime';
  }

  public static function getMenu() {
    return (object) array('name' => 'Дата и время', 'prio' => 2, 'icon' => 'oi oi-clock');
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {
        
      }

      function setValue(data){
        console.log(data);
      }

      function setMode(mode) {
        switch(mode) {
          case 'basic': {
            
          } break;
          case 'advanced': {
            
          } break;
          case 'expert': {
            
          } break;
        }
      }

      

      </script>;
    <?php
  }
}

?>