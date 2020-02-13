<?php

namespace core;

class redCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
//    $result &= self::checkModule('format', 'red', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'T.140 Realtime Text with redundancy', "name" => 'red');
    return $result;
  }

}

?>