<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\h261;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['h261'])&&$modules['format']['h261']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'H.261 video', "class" => 'h261', "codec" => new self());
    return $result;
  }

}

?>