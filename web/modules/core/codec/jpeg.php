<?php

namespace core;

class jpegCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
//    $result &= self::checkModule('format', 'jpeg', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'Joint Photographic Experts Group (JPEG)', "name" => 'jpeg');
    return $result;
  }

}

?>