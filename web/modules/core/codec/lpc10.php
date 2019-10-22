<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\lpc10;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['codec']['lpc10'])&&$modules['codec']['lpc10']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'LPC10', "class" => 'lpc10', "codec" => new self());
    return $result;
  }

}

?>