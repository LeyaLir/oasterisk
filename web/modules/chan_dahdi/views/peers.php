<?php

namespace dahdi;

class DahdiPeerSettings extends \core\MenuModule {

  public static function getLocation() {
    return 'settings/trunks/e1';
  }

  public static function getMenu() {
    return array('E1',1);
  }

  public static function check() {
    return self::checkLicense('oasterisk-e1');
  }

  public static function getZoneInfo() {
    $result = array();
    $result['zoneClass'] = 'dahdi';
    $result['getObjects'] = function () {
                              $peers = array();
                              $reader = new \ExtenReader();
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
                           };
    return $result;
  }

}

?>
