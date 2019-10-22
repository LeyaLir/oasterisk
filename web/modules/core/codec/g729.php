<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\g729;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['g729'])&&$modules['format']['g729']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'G.729', "class" => 'g729', "codec" => new self());
    return $result;
  }

}

?>