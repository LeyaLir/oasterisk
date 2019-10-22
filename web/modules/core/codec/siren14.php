<?php

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;

namespace core\codec\siren14;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/codec');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= isset($modules['format']['siren14'])&&$modules['format']['siren14']['loaded'];
    return $result;
  }

  public function info() {
    $result = array("name" => 'ITU G.722.1 Annex C', "class" => 'siren14', "codec" => new self());
    return $result;
  }

  public function getProp() {
    $props = array();
    $reader = new \Piwik\Ini\IniReader();
    $data = $reader->readFile('/etc/asterisk/codecs.conf');
    $propinfo = array();
    if(isset($data['siren14'])) $propinfo = $data['siren14'];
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
    if(isset($data['siren14'])) $data['siren14']=array();
    foreach($props as $prop) {
      $data['siren14'][$prop['id']]=$prop['value'];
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