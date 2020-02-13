<?php

namespace core;

class uLawCodec extends Codec {

  public static function check($write = false) {
    global $modules;
    $result = true;
    $result &= self::checkModule('format', 'pcm', true);
    return $result;
  }

  public function info() {
    $result = array("title" => 'G.711 µ-law', "name" => 'ulaw');
    return $result;
  }

  public function getProp() {
    $props = array();
    $reader = new \IniReader();
    $data = $reader->readFile('/etc/asterisk/codecs.conf');
    $propinfo = array();
    if(isset($data['ulaw'])) $propinfo = $data['ulaw'];
    else if(isset($data['plc'])) $propinfo = $data['plc'];
    foreach($propinfo as $k => $v) {
      $props[] = array("id" => $k, "value" => $v);
    }
    return $props;
  }

  public function setProp($props) {
    $reader = new \IniReader();
    $writer = new \IniWriter();
    try {
      $data = $reader->readFile('/etc/asterisk/codecs.conf');
    } catch(\Exception $e) {
      $data = array();
    }
    try {
      $writer->comments = $reader->readComments('/etc/asterisk/codecs.conf');
    } catch(\Exception $e) {
    }
    if(isset($data['ulaw'])) $data['ulaw']=array();
    foreach($props as $prop) {
      $data['ulaw'][$prop['id']]=$prop['value'];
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