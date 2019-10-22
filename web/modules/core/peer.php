<?php

namespace core\peer;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'peer');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
//    $result &= checkPriv('system_info');
//    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function agi() {
    global $agi;
    if(isset($_GET['peer'])) {
      $dst='';
      $users = getAsteriskUsers();
      foreach($users as $user) {
        if($user['mode']=='peer') {
          if($_GET['peer']==$user['login']) {
            $agi->verbose('Set dest by login to '.$user['number'],3);
            $dst=$user['number'];
            break;
          } else
          if($_GET['peer']==$user['number']) {
            $agi->verbose('Set dest by number to '.$user['number'],3);
            $dst=$user['login'];
            break;
          }
        }
      }
      $agi->set_variable('DEST',$dst);
    }
  }

}

?>