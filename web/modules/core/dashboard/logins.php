<?php

namespace core\dashboard\logins;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => 'Пользователи', "namespace" => 'manage/dashboard');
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
    global $cache;
    $result = array();
    if(checkPriv('security_reader')) {
      $result['logins'] = array();
      $logins = $cache->get('logins');
      foreach($logins as $login) {
        if($login['profilename']=='') {
          switch($login['profile']) {
            case 'full_control': $login['profilename']='Полный доступ'; break;
            case 'admin': $login['profilename']='Администратор'; break;
            case 'technician': $login['profilename']='Проектировщик'; break;
            case 'operator': $login['profilename']='Оператор'; break;
            case 'agent': $login['profilename']='Агент'; break;
            case 'manager': $login['profilename']='Руководитель'; break;
          }
        }
        if(checkEffectivePriv('security_role', $login['profile'], 'security_reader')) $result['logins'][]=$login;
      }
    }
    return $result;
  }

  public function scripts() {
    printf("
    if(typeof data.logins != 'undefined') {
      if(data.logins.length) {
        var logins=$('<div class=\"list-group\"></div>');
        for(var i = 0; i < data.logins.length; i++) {
          $('<a href=\"/settings/security/users?id='+data.logins[i].login+'\" class=\"small list-group-item list-group-item-action justify-content-between\">'+data.logins[i].name+' ('+data.logins[i].profilename+')<span class=\"badge badge-primary badge-pill right\">'+data.logins[i].ip+'</span></a>').appendTo(logins);
        }
        $('#logins .card-block').html(logins);
      } else $('#logins .card-block').html('');
    } else $('#logins').hide();
    ");
  }

  public function render() {
    printf("
<div class='card' id='logins'>
 <div class='card-header'>
  Пользователи
 </div>
 <div class='card-block'>
 </div>
</div>
    ");
  }

}

?>