<?php

namespace sip;

class SIPPeer extends \core\ChannelPeer {

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function getPeers() {
    $users = array();
    if(isset($this->ami)) {
      $peers = $this->ami->SIPPeers();
      $users = self::getAsteriskPeerInfo($peers);
    } else {
      $peers = array();
      $users = array();
    }
    $reader = new \ExtenReader();
    $data = $reader->readFile('/etc/asterisk/sip.conf');
    if(!isset($this->ami)) {
      foreach($data as $entry => $entrydata) {
        if(!in_array('template',$entrydata['@templates'])) {
          $peerinfo = self::expandSection($data,$entry);
          if(!isset($peerinfo[';type'])) continue;
          $user=array();
          if(($peerinfo[';type']=='peer')&&isset($peerinfo[';remotesecret'])) {
            $user['mode']='trunk';
          } else
          if($peerinfo[';type']=='peer') {
            $user['mode']='peer';
          } else
          if($peerinfo[';type']=='friend') {
            $user['mode']='friend';
          }
          if(isset($user['mode'])) {
            $user['login']=$entry;
            $users[]=$user;
          }
        }
      }
    }
    foreach($users as $k => $v) {
      $users[$k]['mode']='peer';
      if(isset($data[$v['login']])&&(isset($data[$v['login']][';type'])||in_array('inherited',$data[$v['login']]['@templates']))) {
        $peerinfo = self::expandSection($data,$v['login']);
        $users[$k]['mode']=$peerinfo[';type'];
        if(($peerinfo[';type']=='peer')&&isset($peerinfo[';remotesecret'])) {
          $users[$k]['mode']='trunk';
        } else
        if($peerinfo[';type']=='friend') {
          $users[$k]['mode']='friend';
        }
        $users[$k]['name']='';
        $users[$k]['number']='';
        if(isset($peerinfo[';callerid'])) {
//$this-agi->verbose($peerinfo[';callerid'],3);
          if(preg_match('/(".*"|.*)\s*<(.*)>/',$peerinfo[';callerid'],$cid)) {
            $users[$k]['name']=$cid[1];
            $users[$k]['number']=$cid[2];
          } else {
            $users[$k]['name']=$peerinfo[';callerid'];
          }
        }
        if(!isset($data[$v['login']][';description'])) $data[$v['login']][';description']='';
        if($users[$k]['name']=='') $users[$k]['name']=($data[$v['login']][';description']!='')?$data[$v['login']][';description']:$users[$k]['login'];
      } else {
        $peerinfo = $ami->send_request('SIPshowpeer', array('Peer' => $v['login']));
        if($peerinfo['RemoteSecretExist']=='Y') {
          $users[$k]['mode']='user';
        } else if(($peerinfo['RemoteSecretExist']=='N')&&($peerinfo['SecretExist']=='N')&&($peerinfo['MD5SecretExist']=='N')) {
          $users[$k]['mode']='friend';
        }
        if(preg_match('/"(.*)" <(.*)>/',$peerinfo['Callerid'],$cid)) {
          $users[$k]['name']=$cid[1];
          $users[$k]['number']=$cid[2];
        } else {
          $users[$k]['name']=$peerinfo['Callerid'];
        }
        if($users[$k]['number']=='') $users[$k]['number']=(isset($peerinfo['Accountcode'])&&($peerinfo['Accountcode']!=''))?$peerinfo['Accountcode']:$users[$k]['login'];
        if($users[$k]['name']=='') $users[$k]['name']=($peerinfo['Description']!='')?$peerinfo['Description']:$users[$k]['login'];
      }
    }
    if(!isset($this->agi)) {
      $effectiveusers=array();
      foreach($users as $user) {
        if(self::checkEffectivePriv('sip', $user['login'], 'settings_reader')) $effectiveusers[]=$user;
      }
      $users=$effectiveusers;
    }
    return $users;
  }

}

?>
