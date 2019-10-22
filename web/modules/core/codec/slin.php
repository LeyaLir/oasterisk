<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\slin;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['sln'])&&$modules['format']['sln']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => '16 bit Signed Linear PCM', "class" => 'slin', "codec" => new self());
    return $result;
  }

}

?>