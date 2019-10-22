<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\wav;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['wav'])&&$modules['format']['wav']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'Microsoft WAV/WAV16 Format', "class" => 'wav', "codec" => new self());
    return $result;
  }

}

?>