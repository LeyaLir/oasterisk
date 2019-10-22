<?php

namespace core\views\settings\integration;

class Module {

  public function register() {
    $result = array("path" => 'settings/integration', "menu" => array("Интеграция", 9, "oi oi-cloud"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

}

?>