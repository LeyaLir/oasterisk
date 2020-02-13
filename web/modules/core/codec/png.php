<?php

namespace core;

class pngCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
    $result &= self::checkModule('format', 'png', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'Portable Network Graphics (PNG)', "name" => 'png');
    return $result;
  }

}

?>