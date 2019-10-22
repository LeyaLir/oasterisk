<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\jpeg;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['format']['jpeg'])&&$modules['format']['jpeg']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'Joint Photographic Experts Group (JPEG)', "class" => 'jpeg', "codec" => new self());
    return $result;
  }

}

?>