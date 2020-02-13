<?php

namespace core;

class gsmCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
    $result &= self::checkModule('format', 'gsm', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'GSM', "name" => 'gsm');
    return $result;
  }

}

?>