<?php

namespace core;

class ilbcCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
    $result &= self::checkModule('format', 'ilbc', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'iLBC', "name" => 'ilbc');
    return $result;
  }

}

?>