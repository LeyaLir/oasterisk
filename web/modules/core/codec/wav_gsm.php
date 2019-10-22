<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\wav_gsm;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['wav_gsm'])&&$modules['format']['wav_gsm']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'Microsoft WAV (GSM)', "class" => 'wav_gsm', "codec" => new self());
    return $result;
  }

}

?>