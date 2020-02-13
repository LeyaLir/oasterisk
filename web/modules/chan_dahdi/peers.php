<?php

namespace dahdi;

class DahdiPeer extends \core\ChannelPeer {

  public function info() {
    return array("title" => 'E1', "name" => 'dahdi');
  }

  public static function check() {
    return self::checkLicense('oasterisk-e1');
  }

  public function getPeers() {
    global $_AMI;
/*    $users = array();
    $users = $ami->send_request('DAHDIShowChannels', array());*/
    $peers = array();
/*    if(isset($users['Event'])&&($users['Event']=='DAHDIShowChannelsComplete'))
    foreach($users['events'] as $event) {
      if($event['Event']=='DAHDIShowChannels') {
        $peer = array();
        $peer['type']='DAHDI';
        $peer['login']=$event['DAHDIChannel'];
        $peer['name']=$event['Description'];
        $peer['number']=$event['DAHDIChannel'];
        $peer['ip']=null;*/
//        preg_match('/([A-Za-z ]+).*/',$event['Alarm'],$match);
/*        switch($match[1]) {
          case "Red Alarm": {
            $peer['status']='NO SIGNAL';
          } break;
          case "Yellow Alarm": {
            $peer['status']='REMOTE ERR';
          } break;
          case "Blue Alarm": {
            $peer['status']='UNFRAMED';
          } break;
          case "No Alarm": {
            $peer['status']='OK';
          } break;
          default: {
            $peer['status']='UNKNOWN';
          }
        }
        $peer['mode'] = 'peer';
        $peers[]=$peer;
      }
    }*/
    $reader = new \ExtenReader();
    $data = $reader->readFile('/etc/asterisk/chan_dahdi.conf');
    foreach($data as $k => $v) {
      $user = self::expandSection($data, $k);
      if(isset($user[';dahdichan'])) {
        $peer=array();
        $peer['type']='DAHDI';
        $peer['ip']=NULL;
        if(isset($user[';description'])) {
          $peer['name']=$user[';description'];
        } else {
          $peer['name']=$k;
        }
        if(isset($user[';group'])) {
          $peer['login']='g'.$user[';group'];
          if(isset($user[';accountcode'])) {
            $peer['number']=$user[';accountcode'];
          } else {
            $peer['number']=$user[';group'];
          }
          $peer['mode']='friend';
        } else {
          $peer['login']=$k;
          if(isset($user[';accountcode'])) {
            $peer['number']=$user[';accountcode'];
          } else {
            $peer['number']=$user[';dahdichan'];
          }
          $peer['mode']='peer';
        }
        if(self::checkEffectivePriv('dahdi', $peer['login'], 'settings_reader')) $peers[]=$peer;
      }
    }
    return $peers;
  }

}

?>
