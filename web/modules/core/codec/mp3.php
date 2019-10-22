<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\mp3;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['mp3'])&&$modules['format']['mp3']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'MPEG I Layer 3', "class" => 'mp3', "codec" => new self());
    return $result;
  }

}

?>