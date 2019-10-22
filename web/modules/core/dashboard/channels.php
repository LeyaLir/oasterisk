<?php

namespace core\dashboard\channels;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => 'Вызовы', "namespace" => 'manage/dashboard');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkPriv('system_info');
//    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function json() {
    $result = array();
    $result['calls'] = getAsteriskCalls();
    return $result;
  }

  public function scripts() {
    printf("
    if(data.calls.length) {
      var calls=$('<ul class=\"list-group\"></ul>');
      for(var i = 0; i < data.calls.length; i++) {
        $('<li class=\"small list-group-item justify-content-between\">'+data.calls[i].from+' -> '+data.calls[i].to+'<span class=\"badge badge-default badge-pill right\">'+getUTCTime(UTC((new Date())-data.calls[i].start*1000))+'</span></li>').appendTo(calls);
      }
      $('#calls .card-block').html(calls);
    } else $('#calls .card-block').html('');
    ");
  }

  public function render() {
    printf("
<div class='card' id='calls'>
 <div class='card-header'>
  Вызовы
 </div>
 <div class='card-block'>
 </div>
</div>
    ");
  }

}

?>