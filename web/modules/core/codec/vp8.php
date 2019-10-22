<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\vp8;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['vp8'])&&$modules['format']['vp8']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'VP8 video', "class" => 'vp8', "codec" => new self());
    return $result;
  }

}

?>