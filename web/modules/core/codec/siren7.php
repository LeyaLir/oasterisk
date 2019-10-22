<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\siren7;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['siren7'])&&$modules['format']['siren7']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'ITU G.722.1', "class" => 'siren7', "codec" => new self());
    return $result;
  }

  public function getProp() {
    $props = array();
    $reader = new \Piwik\Ini\IniReader();
    $data = $reader->readFile('/etc/asterisk/codecs.conf');
    $propinfo = array();
    if(isset($data['siren7'])) $propinfo = $data['siren7'];
    else if(isset($data['plc'])) $propinfo = $data['plc'];
    foreach($propinfo as $k => $v) {
      $props[] = array("id" => $k, "value" => $v);
    }
    return $props;
  }

  public function setProp($props) {
    $reader = new \Piwik\Ini\IniReader();
    $writer = new \Piwik\Ini\IniWriter();
    try {
      $data = $reader->readFile('/etc/asterisk/codecs.conf');
    } catch(\Exception $e) {
      $data = array();
    }
    try {
      $writer->comments = $reader->readComments('/etc/asterisk/codecs.conf');
    } catch(\Exception $e) {
    }
    if(isset($data['siren7'])) $data['siren7']=array();
    foreach($props as $prop) {
      $data['siren7'][$prop['id']]=$prop['value'];
    }
    try {
      umask(002);
      $writer->writeToFile('/etc/asterisk/codecs.conf', $data);
    } catch(\Exception $e) {
      return false;
    }
    return true;
  }

  public function render() {
    return sprintf('
         <div class="form-group row">
          <div class="col">
           <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="genericplc" checked>
            <span class="custom-control-label">Использовать программное кодирование
             <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Программное кодирование" data-content="Включает использование программного кодировния PLC данных аудио-кодека в случае отсутствия аппаратной поддержки, по умолчанию Включено." data-trigger="hover" data-html=true>?</span>
            </span>
           </label>
          </div>
         </div>
    ');
  }

}

?>