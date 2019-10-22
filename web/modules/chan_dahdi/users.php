<?php

use Piwik\Ini\ExtenReader;

namespace chan_dahdi\users;

class Module {

  public function register() {
    $result = array("path" => 'settings/trunks/e1', "menu" => array('E1',1), "namespace" => 'channel/user');
    return $result;
  }

  public function info() {
    $result = array("name" => 'E1', "class" => 'dahdi', "trunk" => new self(), "zoneclass" => 'dahdi');
    return $result;
  }

  public function check($write = false) {
    return checkLicense('oasterisk-e1');
  }

  public function getObjects() {
    global $ami;
    $peers = array();
    $reader = new \Piwik\Ini\ExtenReader();
    $data = $reader->readFile('/etc/asterisk/chan_dahdi.conf');
    foreach($data as $k => $v) {
      $user = expandSection($data, $k);
      if(isset($user[';dahdichan'])) {
        $peer=array();
        if(isset($user[';description'])) {
          $peer['text']=$user[';description'];
        } else {
          $peer['text']=$k;
        }
        if(isset($user[';group'])) {
          $peer['id']='g'.$user[';group'];
          $peers[]=$peer;
        }
      }
    }
    return $peers;
  }

  public function getUsers() {
    global $ami;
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
    $reader = new \Piwik\Ini\ExtenReader();
    $data = $reader->readFile('/etc/asterisk/chan_dahdi.conf');
    foreach($data as $k => $v) {
      $user = expandSection($data, $k);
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
        if(checkEffectivePriv('dahdi', $peer['login'], 'settings_reader')) $peers[]=$peer;
      }
    }
    return $peers;
  }

}

?>
