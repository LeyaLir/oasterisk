<?php

namespace core\dashboard\users;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => 'Абоненты', "namespace" => 'manage/dashboard');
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
    $result['users'] = array();
    $users = getAsteriskUsers();
    foreach($users as $user) {
      if($user['mode']=='peer') array_push($result['users'],$user);
    }
    return $result;
  }

  public function scripts() {
    printf("
    if(typeof data.users != 'undefined') {
      if(data.users.length) {
        var users=$('<div class=\"list-group\"></div>');
        for(var i = 0; i < data.users.length; i++) {
          var badgeclass='danger';
          switch(data.users[i].status) {
            case 'OK': badgeclass='success'; break;
            case 'BUSY': badgeclass='warning'; break;
            case 'UNMONITORED': badgeclass='secondary'; break;
          }
          if(data.users[i].number=='') data.users[i].number=data.users[i].login;
          $('<a href=\"/settings/users/'+data.users[i].type.toLowerCase()+'?id='+data.users[i].login+'\" class=\"small list-group-item list-group-item-action justify-content-between\">'+data.users[i].name+' ('+data.users[i].number+')<span class=\"badge badge-'+badgeclass+' badge-pill right\">'+data.users[i].type+':'+data.users[i].status+'</span></a>').appendTo(users);
        }
        $('#users .card-block').html(users);
      } else $('#users .card-block').html('');
    } else $('#users').hide();
    ");
  }

  public function render() {
    printf("
<div class='card' id='users'>
 <div class='card-header'>
  Абоненты
 </div>
 <div class='card-block'>
 </div>
</div>
    ");
  }

}

?>