<?php

namespace core;

class NetworkAdaptorsSettingsView extends \view\Collection {

  public static function getLocation() {
    return 'settings/system/networkadaptors';
    //return 'settings/system/hardware/networkadaptors';
  }

  public static function getAPI() {
    return 'system/networkadaptors';
  }

  public static function getViewLocation() {
    return 'system/networkadaptors';
  }

  public static function getMenu() {
    return (object) array('name' => 'Сетевые адаптеры', 'prio' => 2, 'icon' => 'oi oi-transfer');
  }

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {
        // this.id = null;
        this.name = new widgets.input(parent, {id: 'name'}, _('Название адаптера'));
      }

      </script>;
    <?php
  }

}

?>