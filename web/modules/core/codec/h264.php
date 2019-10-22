<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\h264;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['h264'])&&$modules['format']['h264']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'H.264 video', "class" => 'h264', "codec" => new self());
    return $result;
  }

}

?>