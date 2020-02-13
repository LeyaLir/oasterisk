<?php

namespace core;

class wavGsmCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
    $result &= self::checkModule('format', 'wav_gsm', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'Microsoft WAV (GSM)', "name" => 'wav_gsm');
    return $result;
  }

}

?>