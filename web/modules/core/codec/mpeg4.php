<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\mpeg4;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['mpeg4'])&&$modules['format']['mpeg4']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'MPEG4 video', "class" => 'mpeg4', "codec" => new self());
    return $result;
  }

}

?>