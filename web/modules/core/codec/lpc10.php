<?php

namespace core;

class lpc10Codec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['codec']['lpc10'])&&$modules['codec']['lpc10']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("title" => 'LPC10', "name" => 'lpc10');
    return $result;
  }

}

?>