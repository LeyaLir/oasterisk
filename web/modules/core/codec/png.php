<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\png;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['png'])&&$modules['format']['png']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'Portable Network Graphics (PNG)', "class" => 'png', "codec" => new self());
    return $result;
  }

}

?>