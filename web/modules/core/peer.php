<?php

namespace peer;

class PeerModule extends \core\Module {

  public function agi() {
    if(isset($_GET['peer'])) {
      $dst='';
      $users = self::getAsteriskUsers();
      foreach($users as $user) {
        if($user['mode']=='peer') {
          if($_GET['peer']==$user['login']) {
            $this->agi->verbose('Set dest by login to '.$user['number'],3);
            $dst=$user['number'];
            break;
          } else
          if($_GET['peer']==$user['number']) {
            $this->agi->verbose('Set dest by number to '.$user['number'],3);
            $dst=$user['login'];
            break;
          }
        }
      }
      $this->agi->set_variable('DEST',$dst);
    }
  }

}

?>