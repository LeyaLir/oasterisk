<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\t140;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['format']['t140'])&&$modules['format']['t140']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'Passthrough T.140 Realtime Text', "class" => 't140', "codec" => new self());
    return $result;
  }

}

?>