<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\vorbis;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['ogg_vorbis'])&&$modules['format']['ogg_vorbis']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'OGG/Vorbis', "class" => 'ogg_vorbis', "codec" => new self());
    return $result;
  }

}

?>