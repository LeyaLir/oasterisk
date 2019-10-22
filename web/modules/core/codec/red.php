<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\red;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['format']['red'])&&$modules['format']['red']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'T.140 Realtime Text with redundancy', "class" => 'red', "codec" => new self());
    return $result;
  }

}

?>