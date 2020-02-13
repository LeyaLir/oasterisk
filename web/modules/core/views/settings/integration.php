<?php

namespace core;

class IntegrationsSettings extends MenuModule {

  public static function getLocation() {
    return 'settings/integration';
  }

  public static function getMenu() {
    return array("Интеграция", 9, "oi oi-cloud");
  }

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

}

?>