<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\h263p;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['h263'])&&$modules['format']['h263']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'H.263+ video', "class" => 'h263p', "codec" => new self());
    return $result;
  }

}

?>