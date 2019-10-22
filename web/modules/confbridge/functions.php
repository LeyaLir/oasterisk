<?php

namespace confbridge\functions;

use Piwik\Ini\IniReader;

class Module {

  public function check() {
    return true;
  }

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'confbridge');
    return $result;
  }

  public function agi() {
    global $agi;
    $require_room_pin=0;
    $require_user_pin=0;
    $has_room_user=false;
    $requirepin=true;
    $roomenabled=false;
    $confroom=$agi->get_variable('CONFROOM',true);;
    $confgroup=$agi->get_variable('CONFGROUP',true);;
    $cidnum=$agi->get_variable('CIDNUM',true);
    $roomprofile='';
    $userprofile='';
    $menuprofile='';
    $bridge=false;
    $connline=$agi->get_variable('CONNECTEDLINE(all)',true);
    $agi->set_variable('CDR(dclid)',$connline);
    if(isset($_GET['failed'])) {
      $username=$agi->get_variable('CIDNAME',true);
      if($username) $agi->set_variable('CDR(action)',$username);
      if($confroom) $agi->set_variable('CDR(recordingfile)',$confroom);
      if($confgroup) {
        $nofail=getDB('conf_'.$confroom.'/group_'.$confgroup,$cidnum);
        if($nofail) deltreeDB('conf_'.$confroom.'/group_'.$confgroup.'/'.$cidnum);
      } else {
        $nofail=getDB('conf_'.$confroom,$cidnum);
        if($nofail) deltreeDB('conf_'.$confroom.'/'.$cidnum);
      }
      if($nofail) return 0;
    }
    $usernumber=$agi->get_variable('CALLERID(num)',true);
    $channelnumber=explode('/',$agi->get_variable('CHANNEL(name)',true));
    $channelnumber=array_pop($channelnumber);
    if(strrpos($channelnumber,'-')!==false) $channelnumber=substr($channelnumber,0,strrpos($channelnumber,'-'));
    $rooms=array();
    $groups=array();
    $roomlist=self::getRooms();
    foreach($roomlist as $roomname) {
      $rooms[$roomname]=self::getPersistentRoomData($roomname);
    }
    $grouplist=self::getGroups();
    foreach($grouplist as $groupname) {
      $groups[$groupname]=self::getPersistentGroupData($groupname);
    }
    if(isset($_GET['incoming'])) { //incoming calls to confbridge processing (dialog)
      //search active rooms and check dialed number, room and user pincode, select apropriate room
      foreach($rooms as $roomname => $room) { //Scan room info
        if($room['active']) {
          if(strlen($room['pin'])>$require_room_pin) $require_room_pin=strlen($room['pin']);
          foreach($room['users'] as $user) {
            $roomusernumber=explode('/',$user['chan']);
            $chantype=$roomusernumber[0];
            $roomusernumber=array_pop($roomusernumber);
            if(($chantype=='DAHDI')&&in_array($roomusernumber[0],array('U','I','N','L','S','V','R'))) {
              $roomusernumber=substr($roomusernumber,1);
            }
            if(($roomusernumber==$usernumber)||($roomusernumber==$channelnumber)) {
              $has_room_user=true;
              if(strlen($user['pin'])>$require_user_pin) $require_user_pin=strlen($user['pin']);
            }
          }
          foreach($room['groups'] as $groupname) {
            $groupname=$groupname['id'];
            foreach($groups[$groupname]['users'] as $user) {
              $groupusernumber=explode('/',$user['chan']);
              $chantype=$groupusernumber[0];
              $groupusernumber=array_pop($groupusernumber);
              if(($chantype=='DAHDI')&&in_array($groupusernumber[0],array('U','I','N','L','S','V','R'))) {
                $groupusernumber=substr($groupusernumber,1);
              }
              if(($groupusernumber==$usernumber)||($groupusernumber==$channelnumber)) {
                $has_room_user=true;
                if(strlen($user['pin'])>$require_user_pin) $require_user_pin=strlen($user['pin']);
              }
            }
          }
        }
      }
      $confroom=$agi->get_variable('EXTEN',true);
      $roompin=$agi->get_variable('ROOM_PIN',true);
      $userpin=$agi->get_variable('USER_PIN',true);
      while(true) {
      if(!$has_room_user) {
        $require_room_pin=8;
        $require_user_pin=8;
      }
      if($require_room_pin&&!$roompin) {
        $agi->exec('Read','ROOM_PIN'.$agi->option_delim.'conf-getconfno'.$agi->option_delim.$require_room_pin.$agi->option_delim.$agi->option_delim.'10');
        $roompin=$agi->get_variable('ROOM_PIN',true);
      }
      if($require_user_pin&&!$userpin) {
        $agi->exec('Read','USER_PIN'.$agi->option_delim.'confbridge-pin'.$agi->option_delim.$require_user_pin.$agi->option_delim.$agi->option_delim.'10');
        $userpin=$agi->get_variable('USER_PIN',true);
      }
      foreach($rooms as $roomname => $room) { //Search valid room
        if($room['active']&&($room['pin']==$roompin)) {
          foreach($room['users'] as $user) {
            $roomusernumber=explode('/',$user['chan']);
            $chantype=$roomusernumber[0];
            $roomusernumber=array_pop($roomusernumber);
            if(($chantype=='DAHDI')&&in_array($roomusernumber[0],array('U','I','N','L','S','V','R'))) {
              $roomusernumber=substr($roomusernumber,1);
            }
            if((($has_room_user&&(($roomusernumber==$usernumber)||($roomusernumber==$channelnumber)))||(!$has_room_user))&&($user['pin']==$userpin)) {
              if(!(($roomusernumber==$usernumber)||($roomusernumber==$channelnumber))&&($room['regex']!='')&&(preg_match('/'.$room['regex'].'/m',$usernumber))) continue;
//              $agi->verbose('roomuser: '.$roomusernumber.', cidnum: '.$usernumber.', channum: '.$channelnumber.', regex: '.$room['regex'],3);
              $roomenabled=true;
              $confroom=$roomname;
              $roomprofile=$room['profile'];
              $userprofile=$user['profile'];
              $menuprofile=$user['menu'];
              $maxcount=$room['maxcount'];
              $agi->set_variable('EXTENDNUM',$user['extnum']);
              if($maxcount) $agi->set_variable('CONFBRIDGE(bridge,max_members)',$maxcount);
              $agi->set_variable('CALLERID(name)',$user['callerid']);
              if(!(($roomusernumber==$usernumber)||($roomusernumber==$channelnumber))) {
                $agi->set_variable('CALLERID(name)',$user['callerid'].' ('.$usernumber.')');
                $agi->set_variable('CALLERID(num)',$roomusernumber);
              }
              break;
            }
          }
          if($roomenabled) break;
          foreach($room['groups'] as $groupname) {
            $groupname=$groupname['id'];
            foreach($groups[$groupname]['users'] as $user) {
              $groupusernumber=explode('/',$user['chan']);
              $chantype=$groupusernumber[0];
              $groupusernumber=array_pop($groupusernumber);
              if(($chantype=='DAHDI')&&in_array($groupusernumber[0],array('U','I','N','L','S','V','R'))) {
                $groupusernumber=substr($groupusernumber,1);
              }
              if((($has_room_user&&(($groupusernumber==$usernumber)||($groupusernumber==$channelnumber)))||(!$has_room_user))&&($user['pin']==$userpin)) {
                if(!(($groupusernumber==$usernumber)||($groupusernumber==$channelnumber))&&($room['regex']!='')&&(preg_match('/'.$room['regex'].'/m',$usernumber))) continue;
//                $agi->verbose('grpuser: '.$groupusernumber.', cidnum: '.$usernumber.', channum: '.$channelnumber.', regex: '.$room['regex'],3);
                $roomenabled=true;
                $confroom=$roomname;
                $roomprofile=$room['profile'];
                $userprofile=$user['profile'];
                $menuprofile=$user['menu'];
                $maxcount=$room['maxcount'];
                $agi->set_variable('EXTENDNUM',$user['extnum']);
                if($maxcount) $agi->set_variable('CONFBRIDGE(bridge,max_members)',$maxcount);
                $agi->set_variable('CALLERID(name)',$user['callerid']);
                if(!(($groupusernumber==$usernumber)||($groupusernumber==$channelnumber))) {
                  $agi->set_variable('CALLERID(name)',$user['callerid'].' ('.$usernumber.')');
                  $agi->set_variable('CALLERID(num)',$groupusernumber);
                }
                break;
              }
            }
          }
          if($roomenabled) break;
        }
      }
      if($roomenabled) break;
      if(!$has_room_user) break;
      $has_room_user=false;
      }
    } elseif(isset($_GET['direct'])) { //direct call to named conf (no dialog, pin only)
      $confroom=$agi->get_variable('CONFROOM',true);
      if($confroom=='') $confroom=$agi->get_variable('EXTEN',true);
      $roomprofile=$agi->get_variable('ROOMPROFILE',true);
      $userprofile=$agi->get_variable('USERPROFILE',true);
      $menuprofile=$agi->get_variable('MENUPROFILE',true);
      $maxcount=$agi->get_variable('MAXCOUNT',true);
      if($maxcount) $agi->set_variable('CONFBRIDGE(bridge,max_members)',$maxcount);
      $roomenabled=true;
    } elseif(isset($_GET['outgoing'])) { //outgoing invite, call or schedule event
      $requirepin=false;
      $confroom=$agi->get_variable('CONFROOM',true);
      if($confroom=='') $confroom=$agi->get_variable('EXTEN',true);
      $roomprofile=$agi->get_variable('ROOMPROFILE',true);
      $userprofile=$agi->get_variable('USERPROFILE',true);
      $menuprofile=$agi->get_variable('MENUPROFILE',true);
      $extendnum=$agi->get_variable('EXTENDNUM',true);
      $extenddelay=$agi->get_variable('EXTENDDELAY',true);
      if($extendnum!='') {
       if($extenddelay) {
         sleep($extenddelay);
         $agi->exec('SendDTMF',$extendnum);
       }
      }
      $maxcount=$agi->get_variable('MAXCOUNT',true);
      $chancidname=$agi->get_variable('CALLERID(name)',true);
      $cidnum=$agi->get_variable('CIDNUM',true);
      $cidname=$agi->get_variable('CIDNAME',true);
      if($cidnum) $agi->set_variable('CALLERID(num)',$cidnum);
      if($chancidname=='') $agi->set_variable('CALLERID(name)',$usernumber);
      if($cidname) $agi->set_variable('CALLERID(name)',$cidname);
      if($maxcount) $agi->set_variable('CONFBRIDGE(bridge,max_members)',$maxcount);
      $roomenabled=true;
    } elseif(isset($_GET['bridge'])) { //goto bridge
      $requirepin=false;
      $confroom=$agi->get_variable('CONFROOM',true);
      $roomprofile=$agi->get_variable('ROOMPROFILE',true);
      $userprofile=$agi->get_variable('USERPROFILE',true);
      $menuprofile=$agi->get_variable('MENUPROFILE',true);
      $maxcount=$agi->get_variable('MAXCOUNT',true);
      if($maxcount) $agi->set_variable('CONFBRIDGE(bridge,max_members)',$maxcount);
      $roomenabled=true;
      $bridge=true;
    } elseif(isset($_GET['start'])) { //Call for all users of conference
      $confroom=$agi->get_variable('CONFROOM',true);
      if($confroom=='') $confroom=$agi->get_variable('EXTEN',true);
      self::_startPersistentRoom($confroom);
      return 0;
    } elseif(isset($_GET['failed'])) { //failed spool
      $agi->set_variable('failed',true);
      $roomname=$agi->get_variable('CONFROOM',true);
      $username=$agi->get_variable('CIDNAME',true);
      if($username) $agi->set_variable('CDR(action)',$username);
      if($roomname) $agi->set_variable('CDR(recordingfile)',$roomname);
      if(($nofail!=1)&&isset($rooms[$roomname])) {
        $room = &$rooms[$roomname];
        foreach($room['users'] as $user) {
          $roomusernumber=explode('/',$user['chan']);
          $chantype=$roomusernumber[0];
          $roomusernumber=array_pop($roomusernumber);
          if(($chantype=='DAHDI')&&in_array($roomusernumber[0],array('U','I','N','L','S','V','R'))) {
            $roomusernumber=substr($roomusernumber,1);
          }
          if($roomusernumber==$channelnumber) {
            $nofail=getDB('conf_'.$roomname.'/user_'.$user['intid'],'failed');
            setDB('conf_'.$roomname.'/user_'.$user['intid'],'failed',($nofail==2)?0:1);
          }
        }
        foreach($room['groups'] as $groupname) {
          $groupname=$groupname['id'];
          foreach($groups[$groupname]['users'] as $user) {
            $groupusernumber=explode('/',$user['chan']);
            $chantype=$groupusernumber[0];
            $groupusernumber=array_pop($groupusernumber);
            if(($chantype=='DAHDI')&&in_array($groupusernumber[0],array('U','I','N','L','S','V','R'))) {
              $groupusernumber=substr($groupusernumber,1);
            }
            if($groupusernumber==$channelnumber) {
              $nofail=getDB('conf_'.$roomname.'/group_'.$groupname.'/user_'.$user['intid'],'failed');
              setDB('conf_'.$roomname.'/group_'.$groupname.'/user_'.$user['intid'],'failed',($nofail==2)?0:1);
            }
          }
        }
      }
      return 0;
    } elseif(isset($_GET['hangup'])) { //hangup call
      $failed=$agi->get_variable('failed',true);
      $cancell=$agi->get_variable('CANCELLAST',true);
      $confroom=$agi->get_variable('CONFROOM',true);
      $monfile=$agi->get_variable('MIXMONITOR_FILENAME',true);
      if($monfile!='') $agi->set_variable('CDR(recordingfile)',$monfile);
      $parties=$agi->get_variable('CONFBRIDGE_INFO(parties,'.$confroom.')',true);
      if(!$failed&&($parties==0)) {
        $roomname=$confroom;
        if(isset($rooms[$roomname])) {
          $room = &$rooms[$roomname];
          foreach($room['users'] as $user) {
            $roomusernumber=explode('/',$user['chan']);
            $chantype=$roomusernumber[0];
            $roomusernumber=array_pop($roomusernumber);
            if(($chantype=='DAHDI')&&in_array($roomusernumber[0],array('U','I','N','L','S','V','R'))) {
              $roomusernumber=substr($roomusernumber,1);
            }
            if($roomusernumber==$channelnumber) {
              if(file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$user['intid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$user['intid'].'.call');
            } else {
              if($cancell&&$room['active']&&file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$user['intid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$user['intid'].'.call');
            }
            setDB('conf_'.$roomname.'/user_'.$user['intid'],'failed',0);
          }
          foreach($room['groups'] as $groupname) {
            $groupname=$groupname['id'];
            foreach($groups[$groupname]['users'] as $user) {
              $groupusernumber=explode('/',$user['chan']);
              $chantype=$groupusernumber[0];
              $groupusernumber=array_pop($groupusernumber);
              if(($chantype=='DAHDI')&&in_array($groupusernumber[0],array('U','I','N','L','S','V','R'))) {
                $groupusernumber=substr($groupusernumber,1);
              }
              setDB('conf_'.$roomname.'/group_'.$groupname.'/user_'.$user['intid'],'failed',0);
              if($groupusernumber==$channelnumber) {
                if(file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$groupname.'_user_'.$user['intid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$groupname.'_user_'.$user['intid'].'.call');
              } else {
                if($cancell&&$room['active']&&file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$groupname.'_user_'.$user['intid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$groupname.'_user_'.$user['intid'].'.call');
              }
            }
          }
        }
      }
      return 0;
    }
    if(!$roomenabled) {
      $agi->exec('Playback','conf-invalidpin');
      $agi->set_variable('CDR(action)','invalidpin');
      return 1; //unknown action
    }
    $agi->set_variable('CONFROOM',$confroom);
    $agi->set_variable('ROOMPROFILE',$roomprofile);
    $agi->set_variable('USERPROFILE',$userprofile);
    $agi->set_variable('MENUPROFILE',$menuprofile);

    //collect room and group data
    $agi->set_variable('CONFBRIDGE(bridge,template)',$roomprofile);
    $language=$agi->get_variable('CHANNEL(language)',true);
    $agi->set_variable('CONFBRIDGE(bridge,language)',$language);
    $agi->set_variable('CONFBRIDGE(user,template)',$userprofile);

    if(!$bridge) {
      $nopin=$agi->get_variable('NOPIN',true);
      if(!$nopin) {
        $parties=$agi->get_variable('CONFBRIDGE_INFO(parties,'.$confroom.')',true);
        if($parties==0) { //reset temporary pin if first user
          setDB('conf_'.$confroom,'pin','');
        }
        $roomtmppin=getDB('conf_'.$confroom,'pin');
        if($requirepin&&$roomtmppin) { //if temporary pin required
          $agi->set_variable('CONFBRIDGE(user,pin)',$roomtmppin);
        }
      }
      $agi->set_variable('NOPIN','1');

      //set success state
      $roomname=$confroom;
      if(isset($rooms[$roomname])) {
        $room = &$rooms[$roomname];
        foreach($room['users'] as $user) {
          $roomusernumber=explode('/',$user['chan']);
          $chantype=$roomusernumber[0];
          $roomusernumber=array_pop($roomusernumber);
          if(($chantype=='DAHDI')&&in_array($roomusernumber[0],array('U','I','N','L','S','V','R'))) {
            $roomusernumber=substr($roomusernumber,1);
          }
          if(($roomusernumber==$usernumber)||($roomusernumber==$channelnumber)) {
            if(isset($_GET['incoming'])&&file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$user['intid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$user['intid'].'.call');
            setDB('conf_'.$roomname.'/user_'.$user['intid'],'failed',0);
          }
        }
        foreach($room['groups'] as $groupname) {
          $groupname=$groupname['id'];
          foreach($groups[$groupname]['users'] as $user) {
            $groupusernumber=explode('/',$user['chan']);
            $chantype=$groupusernumber[0];
            $groupusernumber=array_pop($groupusernumber);
            if(($chantype=='DAHDI')&&in_array($groupusernumber[0],array('U','I','N','L','S','V','R'))) {
              $groupusernumber=substr($groupusernumber,1);
            }
            if(($groupusernumber==$usernumber)||($groupusernumber==$channelnumber)) {
              if(isset($_GET['incoming'])&&file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$groupname.'_user_'.$user['intid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$groupname.'_user_'.$user['intid'].'.call');
              setDB('conf_'.$roomname.'/group_'.$groupname.'/user_'.$user['intid'],'failed',0);
            }
          }
        }
      }
    }

    while(true) {
      if($bridge) {
        $confsubroom=$agi->get_variable('NEWBRIDGE',true);
        if($confsubroom=='') $confsubroom=$confroom.'&'.$agi->get_variable('CALLERID(num)',true);
        $agi->verbose('Confsubroom name is '.$confsubroom,4);
        $connline=$agi->get_variable('CONNECTEDLINE(all)',true);
        $agi->set_variable('CDR(dclid)',$connline);
        $agi->set_variable('CDR(action)','""');
        $agi->set_variable('ISOLATED', '0');
        $agi->set_variable('CONFBRIDGE(user,quiet)','yes');
        $agi->set_variable('CONFBRIDGE(user,announce_user_count)','no');
        $agi->set_variable('CONFBRIDGE(user,music_on_hold_when_empty)','yes');
        $agi->set_variable('CONFBRIDGE(user,wait_marked)','no');
        $agi->set_variable('CONFBRIDGE(user,end_marked)','no');
        $agi->exec('Confbridge', trim($confsubroom.$agi->option_delim.$agi->option_delim.$agi->option_delim.$menuprofile));
        $agi->set_variable('NEWBRIDGE','');
        $agi->set_variable('CONFBRIDGE(user,clear)','');
        $agi->set_variable('CONFBRIDGE(user,template)',$userprofile);
//        $agi->set_variable('CONFBRIDGE(user,wait_marked)','no');
        $agi->set_variable('CONFBRIDGE(user,announce_user_count)','no');
        $monfile=$agi->get_variable('MIXMONITOR_FILENAME',true);
        if($monfile!='') $agi->set_variable('CDR(recordingfile)',$monfile);
        $parties=$agi->get_variable('CONFBRIDGE_INFO(parties,'.$confsubroom.')',true);
        if($parties==1) { // if last user in room - return all
          $agi->verbose('Last user in subroom '.$confsubroom,4);
          system('/usr/sbin/asterisk -rx \'confbridge kick "'.$confsubroom.'" all\'');
        }
        $bridge=false;
      } else {
        $connline=$agi->get_variable('CONNECTEDLINE(all)',true);
        $agi->set_variable('CDR(dclid)',$connline);
        $agi->exec('Confbridge', trim($confroom.$agi->option_delim.$agi->option_delim.$agi->option_delim.$menuprofile));
        $monfile=$agi->get_variable('MIXMONITOR_FILENAME',true);
        if($monfile!='') $agi->set_variable('CDR(recordingfile)',$monfile);
        $status=$agi->get_variable('CONFBRIDGE_RESULT',true);
        $agi->verbose('Confroom '.$confroom.' leave state with '.$status,4);
        if($status=='LEAVE') $bridge=true; else break;
      }
    }
    return 0;
  }

  public static function getConfBridgeChannels() {
    global $ami;
    $tmpchannels = $ami->send_request('Command', array('Command' => 'core show channels concise'));
    if(is_array($tmpchannels)&&isset($tmpchannels['data'])) {
      $tmpchannels = explode("\n",$tmpchannels['data']);
    } else {
      $tmpchannels = explode("\n",$tmpchannels);
    }
    $channels=array();
    foreach($tmpchannels as $channel) {
      $channelname = trim(explode('!',$channel)[0]);
      if(strpos($channelname, 'CBRec/conf-')===0) $channels[]=$channelname;
    }
    return $channels;
  }

  public static function _getRoomList() {
    global $ami;
    $parameters = array();
    $result = $ami->send_request('ConfbridgeListRooms', $parameters);
    $channels = array();
    $tmpchannels = self::getConfBridgeChannels();
    foreach($tmpchannels as $channel) {
      $channels[] = preg_replace('/-uid-.*$/','\1', $channel);
    }
    $rooms = array();
    if(isset($result['Event'])&&($result['Event']=='ConfbridgeListRoomsComplete')) {
      foreach($result['events'] as $event) {
        if(strpos($event['Conference'],'&')===false) {
          $room = array();
          $room['number']=$event['Conference'];
          $room['count']=$event['Parties'];
          $room['marked']=$event['Marked'];
          $room['locked']=$event['Locked']=='Yes';
          $room['muted']=$event['Muted']=='Yes';
          $room['active']=false;
          $room['recording']=in_array('CBRec/conf-'.$room['number'],$channels);
          $rooms[]=$room;
        }
      }
      foreach($result['events'] as $event) {
        if(strpos($event['Conference'],'&')!==false) {
          $found = false;
          foreach($rooms as $primaryroom) {
            if(strpos($event['Conference'],$primaryroom['number'].'&')!==false) {
              $found=true;
              break;
            }
          }
          if(!$found) {
            $room = array();
            $room['number']=substr($event['Conference'],0,strpos($event['Conference'],'&'));
            $room['count']=0;
            $room['marked']=0;
            $room['locked']=false;
            $room['muted']=false;
            $room['recording']=false;
            $rooms[]=$room;
          }
        }
      }
    }
    return $rooms;
  }

  public function getRoomList() {
    return self::_getRoomList();
  }
  
  public function getSubRoomList($roomid) {
    global $ami;
    $parameters = array();
    $result = $ami->send_request('ConfbridgeListRooms', $parameters);
    $channels = array();
    $tmpchannels = self::getConfBridgeChannels();
    foreach($tmpchannels as $channel) {
      $channels[] = preg_replace('/-uid-.*$/','\1', $channel);
    }
    $rooms = array();
    if(isset($result['Event'])&&($result['Event']=='ConfbridgeListRoomsComplete')) {
      foreach($result['events'] as $event) {
        if(strpos($event['Conference'],$roomid.'&')===0) {
          $room = array();
          $room['number']=$event['Conference'];
          $room['count']=$event['Parties'];
          $room['marked']=$event['Marked'];
          $room['locked']=$event['Locked']=='Yes';
          $room['muted']=$event['Muted']=='Yes';
          $room['recording']=in_array('CBRec/conf-'.$room['number'],$channels);
          $rooms[]=$room;
        }
      }
    }
    return $rooms;
  }

  public static function _getRoomInfo($room) {
    global $ami;
    $result = array();
    $profile = $ami->Command("confbridge list \"$room\"");
    if(is_array($profile)) {
      if(isset($profile['data'])) $profile=$profile['data'];
      else return $result;
    }
    $profile = explode("\n", $profile);
    array_shift($profile);
    array_shift($profile);
    if(isset($profile[0])) {
      $profile = trim(substr($profile[0],54,18));
      $reader = new IniReader();
      $confbridgecfg = $reader->readFile('/etc/asterisk/confbridge.conf');
      if(isset($confbridgecfg[$profile])) {
        $result = $confbridgecfg[$profile];
        unset($result['type']);
      }
      $result['profile']=$profile;
    }
    return $result;
  }

  public function getRoomInfo($room) {
    return self::_getRoomInfo($room);
  }

  public static function _getChannels() {
    global $ami;
    $parameters = array();
    $result = $ami->send_request('CoreShowChannels', $parameters);
    $users = array();
    if(isset($result['Event'])&&($result['Event']=='CoreShowChannelsComplete')) {
      foreach($result['events'] as $event) {
        $users[] = $event['Channel'];
      }
    }
    return $users;
  }

  public function getRingUsers($room) {
    global $ami;
    $parameters = array();
    $result = $ami->send_request('CoreShowChannels', $parameters);
    $users = array();
    if(isset($result['Event'])&&($result['Event']=='CoreShowChannelsComplete')) {
      foreach($result['events'] as $event) {
        if($event['ChannelState']==5) {
          $confnum=$ami->GetVar($event['Channel'],'CONFROOM');
          if(isset($confnum['Value'])&&($confnum['Value']==$room)) {
            $user = array();
            $user['confnum']=$confnum['Value'];
            $confnum=$ami->GetVar($event['Channel'],'USERPROFILE');
            if(isset($confnum['Value'])) {
              $user['profile'] = $confnum['Value'];
            } else {
              $user['profile'] = 'default_user';
            }
            $extnum=$ami->GetVar($event['Channel'],'EXTENDNUM');
            if(isset($extnum['Value'])) {
              $user['extnum'] = $extnum['Value'];
            } else {
              $user['extnum'] = '';
            }
            $cidnum=$ami->GetVar($event['Channel'],'CIDNUM');
            if(isset($cidnum['Value'])) {
              $user['number'] = $cidnum['Value'];
            } else {
              $user['number'] = $event['CallerIDNum'];
            }
            $cidname=$ami->GetVar($event['Channel'],'CIDNAME');
            if(isset($cidnum['Value'])) {
              $user['callerid'] = $cidname['Value'];
            } else {
              $user['callerid'] = $event['CallerIDName'];
            }
            $user['channel'] = $event['Channel'];
            $users[]=$user;
          }
        }
      }
    }
    return $users;
  }

  public function getRoomUsers($room) {
    global $ami;
    $parameters = array('Conference' => $room);
    $result = $ami->send_request('ConfbridgeList', $parameters);
    $users = array();
    if(isset($result['Event'])&&($result['Event']=='ConfbridgeListComplete')) {
      foreach($result['events'] as $event) {
        $user = array();
        $user['number'] = $event['CallerIDNum'];
        $user['name'] = $event['CallerIDName'];
        $user['channel'] = $event['Channel'];
        $user['admin'] = $event['Admin']=='Yes';
        $user['marked'] = $event['MarkedUser']=='Yes';
        $user['waitmarked'] = $event['WaitMarked']=='Yes';
        $user['endmarked'] = $event['EndMarked']=='Yes';
        $user['waiting'] = $event['Waiting']=='Yes';
        $user['muted'] = $event['Muted']=='Yes';
        $user['isolated'] = $ami->GetVar($event['Channel'],'ISOLATED')['Value']==1;
        $user['extnum'] = $ami->GetVar($event['Channel'],'EXTENDNUM')['Value'];
        $user['start'] = time()-$event['AnsweredTime'];
        $users[]=$user;
      }
    }
    return $users;
  }

  public function getPin($room) {
    return getDB('conf_'.$room, 'pin');
  }

  public function setPin($room, $pin) {
    return setDB('conf_'.$room, 'pin', $pin);
  }

  public function configReload() {
    global $ami;
    $ami->send_request('Command', array('Command' => 'module reload app_confbridge'));
    return true;
  }

  public function kickUsers($room, $users) {
    global $ami;
    global $cache;
    if(strpos($room,'&')!==false) {
      $roomname=substr($room, 0, strpos($room, '&'));
    } else {
      $roomname=$room;
    }
    $roominfo=$cache->get('room_'.str_replace(' ','_',$roomname));
    if(!is_array($roominfo)) return array();
    $res=array();
    $requests=array();
    foreach($users as $user) {
      $request=array();
      $user['id']=null;
      $request['dialing']=true;
      foreach($roominfo['users'] as $userkey=>$userentry) {
        if(($userentry['channel']==$user['user'])&&($userentry['groupid']==$user['groupid'])) {
          $user['id']=$userkey;
          $user['online']=$userentry['online']||(isset($userentry['dialing'])&&$userentry['dialing']);
          $request['dialing']=isset($userentry['dialing'])&&$userentry['dialing'];
        }
      }
      foreach($roominfo['groups'] as $groupentry) {
        if($user['id']===null) {
          foreach($groupentry['users'] as $userkey=>$userentry) {
            if(($userentry['channel']==$user['user'])&&($userentry['groupid']==$user['groupid'])) {
              $user['id']=$userkey;
              $user['online']=true;
            }
          }
        }
      }
      if($user['id']===null) continue;
      $request['userid']=$user['id'];
      $request['groupid']=$user['groupid'];
      if($user['online']) {
        $parameters = array('Channel' => $user['user']);
        $parameters2 = array('Flags' => 'r');
        $ami->send_request('CDRFork', array_merge($parameters, $parameters2), true);
        $parameters2 = array('Variable' => 'action', 'Value' => 'kick');
        $ami->send_request('CDRSet', array_merge($parameters, $parameters2), true);
        if(strpos($room,'&')===false) {
          $user['kick']=false;
        }
        if($user['kick']) {
          $parameters2 = array('Conference' => $room);
          $request['params']=array_merge($parameters, $parameters2);
          $request['action']='ConfbridgeKick';
        }
        if(!$user['kick']) {
          if($parameters) {
            $request['params']=$parameters;
            $request['action']='Hangup';
          }
        }
      }
      $request['reset']=strpos($room,'&')===false;
      $requests[]=$request;
    }
    foreach($requests as $request) {
      if(isset($request['action'])) {
        $res = $ami->send_request($request['action'], $request['params'], true);
      }
      if($request['reset']) {
        if($request['groupid']&&$request['userid']) {
          if(file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$request['groupid'].'_user_'.$request['userid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_group_'.$request['groupid'].'_user_'.$request['userid'].'.call');
        } elseif($request['userid']) {
          if(file_exists('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$request['userid'].'.call')) unlink('/var/spool/asterisk/outgoing/room_'.$roomname.'_user_'.$request['userid'].'.call');
        }
      }
    }
    foreach($requests as $request) {
      if($request['reset']) {
        if($request['groupid']&&$request['userid']) {
          setDB('conf_'.$roomname.'/group_'.$request['groupid'].'/user_'.$request['userid'],'failed',($request['dialing'])?2:0);
        } elseif($request['userid']) {
          setDB('conf_'.$roomname.'/user_'.$request['userid'],'failed',($request['dialing'])?2:0);
        }
      }
    }
    return true;
  }

  public function kickUser($room, $user) {
    global $ami;
    $parameters = array('Conference' => $room, 'Channel' => $user);
    $res = $ami->send_request('ConfbridgeKick', $parameters);
    if(($res['Response']=='Success')&&(strpos($room,'&')===false)) {
      $parameters = array('Channel' => $user, 'Flags' => 'r');
      $ami->send_request('CDRFork', $parameters);
      $parameters = array('Channel' => $user, 'Variable' => 'action', 'Value' => 'kick');
      $ami->send_request('CDRSet', $parameters);
    } else {
      error_log('failed '.$user.' not in bridge yet, hangup him');
      $parameters = array('Channel' => $user, 'Context' => 'confbridge', 'Exten' => 'h', 'Priority' => 1);
      $res=$ami->send_request('Redirect', $parameters);
    }
    return $res['Response']=='Success';
  }

  public function hangupUser($user) {
    global $ami;
    $parameters = array('Channel' => $user, 'Context' => 'confbridge', 'Exten' => 'h', 'Priority' => 1);
    $ami->send_request('Redirect', $parameters);
    return true;
  }

  public function isolateUser($room, $user) {
    global $ami;
    $isolated = $ami->GetVar($user,'ISOLATED')['Value'];
    if($isolated==1) {
      $ami->SetVar($user,'ISOLATED', 0);
      $parameters = array('Direction' => 'all', 'State' => 'off', 'Channel' => $user);
      $ami->send_request('MuteAudio', $parameters);
      $parameters = array('Channel' => $user, 'Flags' => 'r');
      $ami->send_request('CDRFork', $parameters);
      $parameters = array('Channel' => $user, 'Variable' => 'action', 'Value' => 'unhold');
      $ami->send_request('CDRSet', $parameters);
    } else {
      $ami->SetVar($user,'ISOLATED', 1);
      $parameters = array('Direction' => 'all', 'State' => 'on', 'Channel' => $user);
      $ami->send_request('MuteAudio', $parameters);
      $parameters = array('Channel' => $user, 'Flags' => 'r');
      $ami->send_request('CDRFork', $parameters);
      $parameters = array('Channel' => $user, 'Variable' => 'action', 'Value' => 'hold');
      $ami->send_request('CDRSet', $parameters);
    }
    return true;
  }

  public function inviteUser($room, $room_profile, $profile, $menu, $user, $callerid, $extendnum, $extenddelay) {
    global $ami;
    $chanarr=explode('/',$user);
    $number = array_pop($chanarr);
    $alias=getDB('conf_'.$room, 'alias');
    if(trim($alias)=='') {
      $users=getAsteriskUsers();
      if(count($chanarr)>1) {
        $login=array_pop($chanarr);
      } else {
        $login=$number;
      }
      foreach($users as $v) {
        if($v['login']==$login) {
          $alias = $v['name'].' <'.$v['number'].'>';
          break;
        }
      }
    }
    $parameters = array('Channel' => $user, 'Context' => 'confbridge', 'Exten' => $room, 'Priority' => 1, 'Variable' => array('ROOMPROFILE='.$room_profile, 'USERPROFILE='.$profile, 'MENUPROFILE='.$menu, 'CONFROOM='.$room, 'CIDNUM='.$number, 'CIDNAME='.$callerid, 'NOPIN=1', 'EXTENDDELAY='.$extenddelay, 'EXTENDNUM="'.addslashes($extendnum).'"'), 'CallerID' => "$alias");
    $ami->send_request('Originate', $parameters);
    return true;
  }

  public function mergeUsers($room, $users) {
    global $ami;
    if(is_array($users)&&(count($users)>1)) {
      $brid=substr($users[0],strrpos($users[0],'-')+1);
      while($peer = array_pop($users)) {
        $ami->SetVar($peer,'CONFROOM',$room);
        $parameters = array('Conference' => $room, 'Channel' => $peer);
        $ami->send_request('ConfbridgeUnmute', $parameters);
        $parameters = array('Direction' => 'all', 'State' => 'off', 'Channel' => $peer);
        $ami->send_request('MuteAudio', $parameters);
        $ami->SetVar($peer,'NEWBRIDGE',$room.'&'.$brid);
        $parameters = array('Conference' => $room, 'Channel' => $peer);
        $ami->send_request('ConfbridgeSafeLeave', $parameters);
      }
      return true;
    }
    return false;
  }

  public function muteRoom($room, $user=null) {
    global $ami;
    $parameters = array('Conference' => $room, 'Channel' => ($user==null)?'participants':$user);
    $ami->send_request('ConfbridgeMute', $parameters);
    if($user!=null) {
      $parameters = array('Channel' => $user, 'Flags' => 'r');
      $ami->send_request('CDRFork', $parameters);
      $parameters = array('Channel' => $user, 'Variable' => 'action', 'Value' => 'mute');
      $ami->send_request('CDRSet', $parameters);
    } else {
      $result = $ami->send_request('ConfbridgeList', $parameters);
      if(isset($result['Event'])&&($result['Event']=='ConfbridgeListComplete')) {
        foreach($result['events'] as $event) {
          if($event['MarkedUser']!='Yes') {
            $parameters = array('Channel' => $event['Channel'], 'Flags' => 'r');
            $ami->send_request('CDRFork', $parameters);
            $parameters = array('Channel' => $event['Channel'], 'Variable' => 'action', 'Value' => 'mute');
            $ami->send_request('CDRSet', $parameters);
          }
        }
      }
    }
    return true;
  }

  public function unmuteRoom($room, $user=null) {
    global $ami;
    $parameters = array('Conference' => $room, 'Channel' => ($user==null)?'participants':$user);
    $ami->send_request('ConfbridgeUnmute', $parameters);
    if($user!=null) {
      $parameters = array('Channel' => $user, 'Flags' => 'r');
      $ami->send_request('CDRFork', $parameters);
      $parameters = array('Channel' => $user, 'Variable' => 'action', 'Value' => 'unmute');
      $ami->send_request('CDRSet', $parameters);
    } else {
      $result = $ami->send_request('ConfbridgeList', $parameters);
      if(isset($result['Event'])&&($result['Event']=='ConfbridgeListComplete')) {
        foreach($result['events'] as $event) {
          $parameters = array('Channel' => $event['Channel'], 'Flags' => 'r');
          $ami->send_request('CDRFork', $parameters);
          $parameters = array('Channel' => $event['Channel'], 'Variable' => 'action', 'Value' => 'mute');
          $ami->send_request('CDRSet', $parameters);
        }
      }
    }
    return true;
  }

  public function lockRoom($room) {
    global $ami;
    $parameters = array('Conference' => $room);
    $ami->send_request('ConfbridgeLock', $parameters);
    return true;
  }

  public function unlockRoom($room) {
    global $ami;
    $parameters = array('Conference' => $room);
    $ami->send_request('ConfbridgeUnlock', $parameters);
    return true;
  }

  public function startRecordRoom($room) {
    global $ami;
    $parameters = array('Conference' => $room);
    $ami->send_request('ConfbridgeStartRecord', $parameters);
    $channels = self::getConfBridgeChannels();
    $roomchannel=null;
    foreach($channels as $channel) {
      if(strpos($channel, 'CBRec/conf-'.$room)===0) $roomchannel=$channel;
    }
    if($roomchannel) {
      $monfile = $ami->GetVar($roomchannel,'MIXMONITOR_FILENAME')['Value'];
      $result = $ami->send_request('ConfbridgeList', $parameters);
      $users = array();
      if(isset($result['Event'])&&($result['Event']=='ConfbridgeListComplete')) {
        foreach($result['events'] as $event) {
          $ami->SetVar($event['Channel'], 'CDR(recordingfile)', $monfile);
        }
      }
    }
    return true;
  }

  public function stopRecordRoom($room) {
    global $ami;
    $parameters = array('Conference' => $room);
    $ami->send_request('ConfbridgeStopRecord', $parameters);
    return true;
  }

  public static function getRooms() {
    $room_cnt=getDB('conf_persist', 'count');
    $list = array();
    for($i=1; $i<=$room_cnt; $i++) {
      $list[]=getDB('conf_persist', 'room_'.$i);
    }
    return $list;
  }

  public static function getGroups() {
    $group_cnt=getDB('group_persist', 'count');
    $list = array();
    for($i=1; $i<=$group_cnt; $i++) {
      $list[]=getDB('group_persist', 'group_'.$i);
    }
    return $list;
  }

  public static function setRooms($rooms) {
    $result=true;
    $i=1;
    foreach($rooms as $room) {
      $result&=setDB('conf_persist', 'room_'.$i, $room);
      $i++;
    }
    $result&=setDB('conf_persist', 'count', count($rooms));
    return $result;
  }

  public static function setGroups($groups) {
    $result=true;
    $i=1;
    foreach($groups as $group) {
      $result&=setDB('group_persist', 'group_'.$i, $group);
      $i++;
    }
    $result&=setDB('group_persist', 'count', count($groups));
    return $result;
  }

  public function getPersistentRooms() {
    return self::getRooms();
  }

  public function getPersistentGroups() {
    return self::getGroups();
  }

  public function getPersistentRoom($aroom) {
    return self::getPersistentRoomData($aroom);
  }

  public static function getPersistentRoomData($aroom) {
    global $agi;
    global $ami;
    $room = array();
    $room['pin']=getDB('conf_'.$aroom, 'persist_pin');
    $room['maxcount']=getDB('conf_'.$aroom, 'maxcount');
    $room['regex']=getDB('conf_'.$aroom, 'regex');
    $room['alias']=getDB('conf_'.$aroom, 'alias');
    $room['profile']=getDB('conf_'.$aroom, 'profile');
    $room['days']=getDB('conf_'.$aroom, 'days');
    $room['enabled']=getDB('conf_'.$aroom, 'enabled')=='true';
    $room['activeoncall']=getDB('conf_'.$aroom, 'activeoncall')=='true';
    $room['disallowcallout']=getDB('conf_'.$aroom, 'disallowcallout')=='true';
    $room['from']=getDB('conf_'.$aroom, 'from');
    $room['to']=getDB('conf_'.$aroom, 'to');
    $uoffset=getDB('conf_'.$aroom, 'offset');
    $now = new \DateTime();
    $ftime=explode(':', $room['from']);
    $ttime=explode(':', $room['to']);
    $fschedule = new \DateTime();
    $fschedule->setTimezone(new \DateTimeZone('GMT'));
    $fschedule->setTime($ftime[0],$ftime[1]);
    $tschedule = new \DateTime();
    $tschedule->setTimezone(new \DateTimeZone('GMT'));
    $tschedule->setTime($ttime[0],$ttime[1]);
    if($fschedule->getTimestamp()>$tschedule->getTimestamp()) $tschedule->add(new \DateInterval('P1D'));
    $flschedule = clone $fschedule;
    if(isset($uoffset)&&$uoffset) {
      if($uoffset>0) {
        $flschedule->add(new \DateInterval('PT'.$uoffset.'M'));
      } else {
        $flschedule->sub(new \DateInterval('PT'.(-1*$uoffset).'M'));
      }
    }
    if($flschedule->format('d')>$fschedule->format('d')) {
      $flschedule->sub(new \DateInterval('P1D'));
      $fschedule->sub(new \DateInterval('P1D'));
      $tschedule->sub(new \DateInterval('P1D'));
    } elseif($flschedule->format('d')<$fschedule->format('d')) {
      $flschedule->add(new \DateInterval('P1D'));
      $fschedule->add(new \DateInterval('P1D'));
      $tschedule->add(new \DateInterval('P1D'));
    }
    $room['active']=($room['enabled']&&($now->getTimestamp()>=$fschedule->getTimestamp())&&($now->getTimestamp()<=$tschedule->getTimestamp())&&(($room['days']!='')&&in_array(strtolower($flschedule->format('D')),explode('&',$room['days']))));
    if($agi&&$room['activeoncall']) {
      if($agi->get_variable('CONFBRIDGE_INFO(parties,'.$aroom.')', true)>0) $room['active'] = true;
    } else
    if($ami&&$room['activeoncall']) {
      $roominfo=self::_getRoomInfo($aroom);
      if(isset($roominfo['profile'])) $room['active'] = true;
    }
    $user_cnt=getDB('conf_'.$aroom, 'users');
    $room['users'] = array();
    for($i=1; $i<=$user_cnt; $i++) {
      $user = array();
      $user['intid']=$i;
      $user['pin']=getDB('conf_'.$aroom, 'user_'.$i.'/pin');
      $user['callerid']=getDB('conf_'.$aroom, 'user_'.$i.'/callerid');
      $user['profile']=getDB('conf_'.$aroom, 'user_'.$i.'/profile');
      $user['menu']=getDB('conf_'.$aroom, 'user_'.$i.'/menu');
      $user['chan']=getDB('conf_'.$aroom, 'user_'.$i.'/chan');
      $user['delay']=getDB('conf_'.$aroom, 'user_'.$i.'/delay');
      $user['failed']=getDB('conf_'.$aroom, 'user_'.$i.'/failed');
      $user['auto']=getDB('conf_'.$aroom, 'user_'.$i.'/auto')=='true';
      $user['extnum']=getDB('conf_'.$aroom, 'user_'.$i.'/extnum');
      $user['extdelay']=getDB('conf_'.$aroom, 'user_'.$i.'/extdelay');
      $user['retry']=getDB('conf_'.$aroom, 'user_'.$i.'/retry');
      $user['retries']=getDB('conf_'.$aroom, 'user_'.$i.'/retries');
      $user['timeout']=getDB('conf_'.$aroom, 'user_'.$i.'/timeout');
      if($user['timeout']=='') $user['timeout']=10;
      if($user['retries']=='') $user['retries']=2;
      if($user['retry']=='') $user['retry']=5;
      $room['users'][]=$user;
    }
    $group_cnt=getDB('conf_'.$aroom, 'groups');
    $room['groups'] = array();
    for($i=1; $i<=$group_cnt; $i++) {
      $group = array();
      $group['id']=getDB('conf_'.$aroom, 'group_'.$i.'/id');
      $room['groups'][]=$group;
    }
    return $room;
  }

  public function getPersistentGroup($aroom, $agroup) {
    return self::getPersistentGroupData($agroup, $aroom);
  }
  
  public static function getPersistentGroupData($agroup, $aroom=null) {
    $group = array();
    $group['users'] = array();
    $user_cnt=getDB('group_'.$agroup, 'users');
    for($i=1; $i<=$user_cnt; $i++) {
      $user = array();
      $user['intid']=$i;
      $user['pin']=getDB('group_'.$agroup, 'user_'.$i.'/pin');
      $user['callerid']=getDB('group_'.$agroup, 'user_'.$i.'/callerid');
      $user['profile']=getDB('group_'.$agroup, 'user_'.$i.'/profile');
      $user['menu']=getDB('group_'.$agroup, 'user_'.$i.'/menu');
      $user['chan']=getDB('group_'.$agroup, 'user_'.$i.'/chan');
      $user['delay']=getDB('group_'.$agroup, 'user_'.$i.'/delay');
      if($aroom) $user['failed']=getDB('conf_'.$aroom, 'group_'.$agroup.'/user_'.$i.'/failed');
      $user['auto']=getDB('group_'.$agroup, 'user_'.$i.'/auto')=='true';
      $user['extnum']=getDB('group_'.$agroup, 'user_'.$i.'/extnum');
      $user['extdelay']=getDB('group_'.$agroup, 'user_'.$i.'/extdelay');
      $user['retry']=getDB('group_'.$agroup, 'user_'.$i.'/retry');
      $user['retries']=getDB('group_'.$agroup, 'user_'.$i.'/retries');
      $user['timeout']=getDB('group_'.$agroup, 'user_'.$i.'/timeout');
      if($user['timeout']=='') $user['timeout']=10;
      if($user['retries']=='') $user['retries']=2;
      if($user['retry']=='') $user['retry']=5;
      $group['users'][]=$user;
    }
    return $group;
  }

  public function removePersistentRoom($aroom) {
    $rooms=self::getRooms();
    if(($key = array_search($aroom, $rooms)) !== false) {
      $pin=getDB('conf_'.$aroom, 'pin');
      $result=deltreeDB('conf_'.$aroom);
      setDB('conf_'.$aroom, 'pin', $pin);
      unset($rooms[$key]);
      self::setRooms($rooms);
      $user_cnt=getDB('conf_'.$aroom, 'users');
      for($i=1; $i<=$user_cnt; $i++) {
        $result&=deltreeDB('conf_'.$aroom.'/user_'.$i);
      }
      $result&=deltreeDB('conf_'.$aroom, 'users');
      return $result;
    }
    return false;
  }

  public function removePersistentGroup($agroup) {
    $groups=self::getGroups();
    if(($key = array_search($agroup, $groups)) !== false) {
      unset($groups[$key]);
      $result=self::setGroups($groups);
      $user_cnt=getDB('group_'.$agroup, 'users');
      for($i=1; $i<=$user_cnt; $i++) {
        $result&=deltreeDB('group_'.$agroup.'/user_'.$i);
      }
      $result&=deltreeDB('group_'.$agroup, 'users');
      $roomlist = self::getRooms();
      foreach($rooms as $room) { 
        $grp_cnt=getDB('conf_'.$room, 'groups');
        $found=false;
        $groupsdata=array();
        for($i=1; $i<=$grp_cnt; $i++) {
          $groupdata=array();
          $groupdata['id']=getDB('conf_'.$room.'/group_'.$i, 'id');
          if($groupdata['id']==$agroup) $found=true; else $groupsdata[]=$groupdata;
        }
        if($found) {
          for($i=1; $i<=$grp_cnt; $i++) {
            $result&=deltreeDB('conf_'.$room.'/group_'.$i);
          }
          setDB('conf_'.$room, 'groups', count($groupsdata));
          for($i=1; $i<=count($groupsdata); $i++) {
            setDB('conf_'.$room.'/group_'.$i, 'id', $groupsdata[$i-1]['id']);
          }
        }
      }
      return $result;
    }
    return false;
  }

  public function savePersistentRoom($old_id, $new_id, $palias, $ppin, $pcount, $regex, $profile, $users, $from, $to, $offset, $days, $enabled, $groups, $activeoncall, $disallowcallout) {
    $rooms = self::getRooms();
    $result=true;
    if((!$old_id)&&(in_array($new_id, $rooms))) return false;
    if(($key = array_search($old_id, $rooms)) !== false) {
      if($old_id!=$new_id) {
        if(in_array($new_id, $rooms)) return false;
        $pin=getDB('conf_'.$old_id, 'pin');
        $result&=deltreeDB('conf_'.$old_id);
        setDB('conf_'.$new_id, 'pin', $pin);
        unset($rooms[$key]);
        $rooms[]=$new_id;
        self::setRooms($rooms);
      } else {
        $user_cnt=getDB('conf_'.$old_id, 'users');
        for($i=1; $i<=$user_cnt; $i++) {
          $result&=deltreeDB('conf_'.$old_id.'/user_'.$i);
        }
        deltreeDB('conf_'.$old_id, 'users');
        $grp_cnt=getDB('conf_'.$old_id, 'groups');
        for($i=1; $i<=$grp_cnt; $i++) {
          $result&=deltreeDB('conf_'.$old_id.'/group_'.$i);
        }
        deltreeDB('conf_'.$old_id, 'groups');
      }
    } else {
      $rooms[]=$new_id;
      self::setRooms($rooms);
    }
    setDB('conf_'.$new_id, 'persist_pin', $ppin);
    setDB('conf_'.$new_id, 'maxcount', $pcount);
    setDB('conf_'.$new_id, 'regex', $regex);
    setDB('conf_'.$new_id, 'alias', $palias);
    setDB('conf_'.$new_id, 'profile', $profile);
    setDB('conf_'.$new_id, 'days', $days);
    setDB('conf_'.$new_id, 'enabled', $enabled);
    setDB('conf_'.$new_id, 'activeoncall', $activeoncall);
    setDB('conf_'.$new_id, 'disallowcallout', $disallowcallout);
    setDB('conf_'.$new_id, 'from', $from);
    setDB('conf_'.$new_id, 'to', $to);
    setDB('conf_'.$new_id, 'offset', $offset);
    setDB('conf_'.$new_id, 'users', count($users));
    for($i=1; $i<=count($users); $i++) {
      setDB('conf_'.$new_id.'/user_'.$i, 'pin', $users[$i-1]['pin']);
      setDB('conf_'.$new_id.'/user_'.$i, 'callerid', $users[$i-1]['callerid']);
      setDB('conf_'.$new_id.'/user_'.$i, 'profile', $users[$i-1]['profile']);
      setDB('conf_'.$new_id.'/user_'.$i, 'menu', $users[$i-1]['menu']);
      setDB('conf_'.$new_id.'/user_'.$i, 'chan', $users[$i-1]['chan']);
      setDB('conf_'.$new_id.'/user_'.$i, 'auto', $users[$i-1]['auto']);
      setDB('conf_'.$new_id.'/user_'.$i, 'delay', ($users[$i-1]['delay']?$users[$i-1]['delay']:0));
      setDB('conf_'.$new_id.'/user_'.$i, 'extnum', $users[$i-1]['extnum']);
      setDB('conf_'.$new_id.'/user_'.$i, 'extdelay', $users[$i-1]['extdelay']);
      setDB('conf_'.$new_id.'/user_'.$i, 'retry', $users[$i-1]['retry']);
      setDB('conf_'.$new_id.'/user_'.$i, 'retries', $users[$i-1]['retries']);
      setDB('conf_'.$new_id.'/user_'.$i, 'timeout', $users[$i-1]['timeout']);
    }
    setDB('conf_'.$new_id, 'groups', count($groups));
    for($i=1; $i<=count($groups); $i++) {
      setDB('conf_'.$new_id.'/group_'.$i, 'id', $groups[$i-1]);
    }
    return $result;
  }

  public function savePersistentGroup($old_id, $new_id, $users) {
    $groups = self::getGroups();
    $result=true;
    if((!$old_id)&&(in_array($new_id, $groups))) return false;
    if(($key = array_search($old_id, $groups)) !== false) {
      if($old_id!=$new_id) {
        if(in_array($new_id, $groups)) return false;
        unset($groups[$key]);
        $groups[]=$new_id;
        self::setGroups($groups);
        $roomlist = self::getRooms();
        foreach($rooms as $room) { 
          $grp_cnt=getDB('conf_'.$room, 'groups');
          for($i=1; $i<=$grp_cnt; $i++) {
            $grpid=getDB('conf_'.$room.'/group_'.$i, 'id');
            if($grpid==$old_id) setDB('conf_'.$room.'/group_'.$i, 'id', $new_id);
          }
        }
      }
      $user_cnt=getDB('group_'.$old_id, 'users');
      for($i=1; $i<=$user_cnt; $i++) {
        $result&=deltreeDB('group_'.$old_id.'/user_'.$i);
      }
      $result&=deltreeDB('group_'.$old_id, 'users');
    } else {
      $groups[]=$new_id;
      self::setGroups($groups);
    }
    setDB('group_'.$new_id, 'users', count($users));
    for($i=1; $i<=count($users); $i++) {
      setDB('group_'.$new_id.'/user_'.$i, 'pin', $users[$i-1]['pin']);
      setDB('group_'.$new_id.'/user_'.$i, 'callerid', $users[$i-1]['callerid']);
      setDB('group_'.$new_id.'/user_'.$i, 'profile', $users[$i-1]['profile']);
      setDB('group_'.$new_id.'/user_'.$i, 'menu', $users[$i-1]['menu']);
      setDB('group_'.$new_id.'/user_'.$i, 'chan', $users[$i-1]['chan']);
      setDB('group_'.$new_id.'/user_'.$i, 'auto', $users[$i-1]['auto']);
      setDB('group_'.$new_id.'/user_'.$i, 'delay', ($users[$i-1]['delay']?$users[$i-1]['delay']:0));
      setDB('group_'.$new_id.'/user_'.$i, 'extnum', $users[$i-1]['extnum']);
      setDB('group_'.$new_id.'/user_'.$i, 'extdelay', $users[$i-1]['extdelay']);
      setDB('group_'.$new_id.'/user_'.$i, 'retry', $users[$i-1]['retry']);
      setDB('group_'.$new_id.'/user_'.$i, 'retries', $users[$i-1]['retries']);
      setDB('group_'.$new_id.'/user_'.$i, 'timeout', $users[$i-1]['timeout']);
    }
    return $result;
  }

  public static function makeCall($roomid, $userid, $groupid, $schedule = null) {
    $user = array();
    $maxcount=getDB('conf_'.$roomid, 'maxcount');
    $alias=getDB('conf_'.$roomid, 'alias');
    $profile=getDB('conf_'.$roomid, 'profile');
    if($groupid=='') {
      $retries=getDB('conf_'.$roomid, 'user_'.$userid.'/retries');
      if($retries=='') $retries=2;
      $retry=getDB('conf_'.$roomid, 'user_'.$userid.'/retry');
      if($retry=='') $retry=5;
      $timeout=getDB('conf_'.$roomid, 'user_'.$userid.'/timeout');
      if($timeout=='') $timeout=10;
      $user['callerid']=getDB('conf_'.$roomid, 'user_'.$userid.'/callerid');
      $user['profile']=getDB('conf_'.$roomid, 'user_'.$userid.'/profile');
      $user['menu']=getDB('conf_'.$roomid, 'user_'.$userid.'/menu');
      $user['chan']=getDB('conf_'.$roomid, 'user_'.$userid.'/chan');
      $user['extnum']=getDB('conf_'.$roomid, 'user_'.$userid.'/extnum');
      $user['extdelay']=getDB('conf_'.$roomid, 'user_'.$userid.'/extdelay');
    } else {
      $retries=getDB('group_'.$groupid, 'user_'.$userid.'/retries');
      if($retries=='') $retries=2;
      $retry=getDB('group_'.$groupid, 'user_'.$userid.'/retry');
      if($retry=='') $retry=5;
      $timeout=getDB('group_'.$groupid, 'user_'.$userid.'/timeout');
      if($timeout=='') $timeout=10;
      $user['callerid']=getDB('group_'.$groupid, 'user_'.$userid.'/callerid');
      $user['profile']=getDB('group_'.$groupid, 'user_'.$userid.'/profile');
      $user['menu']=getDB('group_'.$groupid, 'user_'.$userid.'/menu');
      $user['chan']=getDB('group_'.$groupid, 'user_'.$userid.'/chan');
      $user['extnum']=getDB('group_'.$groupid, 'user_'.$userid.'/extnum');
      $user['extdelay']=getDB('group_'.$groupid, 'user_'.$userid.'/extdelay');
    }
    $chandata=explode("/",$user['chan']);
    $user['number']=array_pop($chandata);
    $prefix='';
    if(($chandata[0]=='DAHDI')&&in_array($user['number'][0],array('U','I','N','L','S','V','R'))) {
      $prefix=$user['number'][0];
      $user['number']=substr($user['number'],1);
    }
    if(trim($alias)=='') {
      $users=getAsteriskUsers();
      if(count($chandata)>1) {
        $login=array_pop($chandata);
      } else {
        $login=$user['number'];
      }
      foreach($users as $v) {
        if($v['login']==$login) {
          $alias = $v['name'].' <'.$v['number'].'>';
          break;
        }
      }
    }
    if($prefix!='') {
      if(strpos($alias,'<')!==false) {
        preg_match('/^(.*)\<(.*)\>$/',$alias,$match);
        $alias = $match[1].'<'.$prefix.$match[2].'>';
      } else {
        $alias=$prefix.$alias;
      }
    }

    $parameters = array('Channel' => $user['chan'], 'Context' => 'confbridge', 'MaxRetries' => $retries, 'Extension' => $roomid, 'Priority' => 1, 'Set' => array('CONFGROUP='.$groupid, 'CONFROOM='.$roomid, 'CIDNUM='.$user['number'], 'CIDNAME='.$user['callerid'], 'NOPIN=1', 'EXTENDDELAY='.$user['extdelay'], 'EXTENDNUM='.addslashes($user['extnum']), 'ROOMPROFILE='.$profile, 'USERPROFILE='.$user['profile'], 'MENUPROFILE='.$user['menu'], 'MAXCOUNT='.$maxcount), 'CallerID' => $alias, 'RetryTime' => $retry, 'WaitTime' => $timeout);

    $descriptorspec = array(
      0 => array("pipe", "r"),
      1 => array("pipe", "w"),
      2 => array("pipe", "w")
    );

    $cwd = dirname(__FILE__);
    $env = array('roomid' => $roomid, 'user' => $userid, 'groupid' => $groupid, 'data' => json_encode($parameters), 'schedule' => $schedule);

    $process = proc_open($cwd.'/.call', $descriptorspec, $pipes, $cwd, $env);

    if(is_resource($process)) {
      fclose($pipes[0]);

      $log = stream_get_contents($pipes[1]);
      if($log!='') error_log($log);
      fclose($pipes[1]);
      fclose($pipes[2]);

      $return_value = proc_close($process);
    }
    $result=$return_value===0;

    return $result;
  }

  public function cancelPersistentRoom($roomid) {
    $user_cnt=getDB('conf_'.$roomid, 'users');
    for($i=1; $i<=$user_cnt*2; $i++) {
      if(file_exists('/var/spool/asterisk/outgoing/room_'.$roomid.'_user_'.$i.'.call')&&(filemtime('/var/spool/asterisk/outgoing/room_'.$roomid.'_user_'.$i.'.call')>time())) {
        unlink('/var/spool/asterisk/outgoing/room_'.$roomid.'_user_'.$i.'.call');
      }
    }
    $group_cnt=getDB('conf_'.$roomid, 'groups');
    $room['groups'] = array();
    for($i=1; $i<=$group_cnt; $i++) {
      $groupid=getDB('conf_'.$roomid, 'group_'.$i.'/id');
      $grp_cnt=getDB('group_'.$groupid, 'users');
      for($j=1; $j<=$grp_cnt; $j++) {
        if(file_exists('/var/spool/asterisk/outgoing/room_'.$roomid.'_group_'.$groupid.'_user_'.$j.'.call')&&filemtime('/var/spool/asterisk/outgoing/room_'.$roomid.'_group_'.$groupid.'_user_'.$j.'.call')>time()) {
          unlink('/var/spool/asterisk/outgoing/room_'.$roomid.'_group_'.$groupid.'_user_'.$j.'.call');
        }
      }
    }
  }

  public function callPersistentRoomUser($roomid, $userid, $groupid, $schedule=null) {
    return self::makeCall($roomid, $userid, $groupid, $schedule);
  }

  public static function _startPersistentRoom($roomid, $schedule=null) {
    $result = true;
    $callcount = 0;
    $user_cnt=getDB('conf_'.$roomid, 'users');
    for($i=1; $i<=$user_cnt; $i++) {
     $auto=getDB('conf_'.$roomid, 'user_'.$i.'/auto')=='true';
     $delay=getDB('conf_'.$roomid, 'user_'.$i.'/delay');
     if((($schedule===null)&&$auto)||(($schedule)&&$auto)) {
       $result&=self::makeCall($roomid, $i, '', $schedule-$delay);
       $callcount++;
     }
    }
    $group_cnt=getDB('conf_'.$roomid, 'groups');
    $room['groups'] = array();
    for($i=1; $i<=$group_cnt; $i++) {
      $groupid=getDB('conf_'.$roomid, 'group_'.$i.'/id');
      $grp_cnt=getDB('group_'.$groupid, 'users');
      for($j=1; $j<=$grp_cnt; $j++) {
        $found = false;
        $gchannel=getDB('group_'.$groupid, 'user_'.$j.'/chan');
        for($k=1; $k<=$user_cnt; $k++) {
          $uchannel=getDB('conf_'.$roomid, 'user_'.$k.'/chan');
          if($uchannel==$gchannel) {
            $found=true;
            break;
          }
        }
        if(!$found) {
          $auto=getDB('group_'.$groupid, 'user_'.$j.'/auto')=='true';
          $delay=getDB('group_'.$groupid, 'user_'.$j.'/delay');
          if((($schedule===null)&&$auto)||(($schedule)&&$auto)) {
            $result&=self::makeCall($roomid, $j, $groupid, $schedule-$delay);
            $callcount++;
          }
        }
      }
    }
    return $result&&($callcount>0);
  }

  public function startPersistentRoom($roomid, $schedule=null) {
    return self::_startPersistentRoom($roomid, $schedule);
  }

  public function rescheduleRoomUser($room, $user, $groupid, $next = null) {
    if($next) $now = new \DateTime('@'.$next);
    else $now = new \DateTime();
    $uenabled=getDB('conf_'.$room, 'enabled')=='true';
    if($uenabled) {
      $udays=getDB('conf_'.$room, 'days');
      $ufrom=getDB('conf_'.$room, 'from');
      $uto=getDB('conf_'.$room, 'to');
      $uoffset=getDB('conf_'.$room, 'offset');
      $days=explode('&', $udays);
      $ftime=explode(':', $ufrom);
      $ttime=explode(':', $uto);
      $fschedule = clone $now;
      $fschedule->setTimezone(new \DateTimeZone('GMT'));
      $fschedule->setTime($ftime[0],$ftime[1]);
      $tschedule = clone $now;
      $tschedule->setTimezone(new \DateTimeZone('GMT'));
      $tschedule->setTime($ttime[0],$ttime[1]);
      if($fschedule->getTimestamp()>$tschedule->getTimestamp()) $tschedule->add(new \DateInterval('P1D'));
      $flschedule = clone $fschedule;
      if(isset($uoffset)&&$uoffset) {
        if($uoffset>0) {
          $flschedule->add(new \DateInterval('PT'.$uoffset.'M'));
        } else {
          $flschedule->sub(new \DateInterval('PT'.(-1*$uoffset).'M'));
        }
      }
      if($flschedule->format('d')>$fschedule->format('d')) {
        $flschedule->sub(new \DateInterval('P1D'));
        $fschedule->sub(new \DateInterval('P1D'));
        $tschedule->sub(new \DateInterval('P1D'));
      } elseif($flschedule->format('d')<$fschedule->format('d')) {
        $flschedule->add(new \DateInterval('P1D'));
        $fschedule->add(new \DateInterval('P1D'));
        $tschedule->add(new \DateInterval('P1D'));
      }
      if($now->getTimestamp()>$fschedule->getTimestamp()||(($udays!='')&&!in_array(strtolower($flschedule->format('D')),$days))) {
        $flschedule->add(new \DateInterval('P1D'));
        $fschedule->add(new \DateInterval('P1D'));
        if($udays!='') {
          while(!in_array(strtolower($flschedule->format('D')),$days)) {
            $flschedule->add(new \DateInterval('P1D'));
            $fschedule->add(new \DateInterval('P1D'));
          }
        }
      }
      $schedule=$fschedule->getTimestamp();
    }
    $userid='';
    if($groupid=='') {
      $user_cnt=getDB('conf_'.$room, 'users');
      for($i=1; $i<=$user_cnt; $i++) {
        $chan=getDB('conf_'.$room, 'user_'.$i.'/chan');
        if($chan==$user) {
          $userid=$i;
          break; 
        }
      }
      $auto=getDB('conf_'.$room, 'user_'.$userid.'/auto')=='true';
      $delay=getDB('conf_'.$room, 'user_'.$userid.'/delay');
      setDB('conf_'.$room, 'user_'.$userid.'/failed',0);
      $fgroupid='';
    } else {
      $grp_cnt=getDB('group_'.$groupid, 'users');
      for($i=1; $i<=$grp_cnt; $i++) {
        $chan=getDB('group_'.$groupid, 'user_'.$i.'/chan');
        if($chan==$user) {
          $userid=$i;
          break; 
        }
      }
      $auto=getDB('group_'.$groupid, 'user_'.$userid.'/auto')=='true';
      $delay=getDB('group_'.$groupid, 'user_'.$userid.'/delay');
      setDB('conf_'.$room, 'group_'.$groupid.'/user_'.$userid.'/failed',0);
      $fgroupid='_group_'.$groupid;
    }
    if(file_exists('/var/spool/asterisk/outgoing/room_'.$room.$fgroupid.'_user_'.$userid.'.call')) {
      unlink('/var/spool/asterisk/outgoing/room_'.$room.$fgroupid.'_user_'.$userid.'.call');
    }
    if($uenabled&&$auto&&($udays!='')) {
      self::makeCall($room, $userid, $groupid, $schedule-$delay);
    }
  }

  public static function _getSchedulePersistentRooms($now = null) {
    $rooms = self::getRooms();
    $result=array();
    if($now==null) $now = new \DateTime();
    foreach($rooms as $roomid) {
      $uenabled=getDB('conf_'.$roomid, 'enabled')=='true';
      if($uenabled) {
        $user_cnt=getDB('conf_'.$roomid, 'users');
        $udays=getDB('conf_'.$roomid, 'days');
        $ufrom=getDB('conf_'.$roomid, 'from');
        $uto=getDB('conf_'.$roomid, 'to');
        $uoffset=getDB('conf_'.$roomid, 'offset');
        $days=explode('&', $udays);
        $ftime=explode(':', $ufrom);
        $ttime=explode(':', $uto);
        $fschedule = clone $now;
        $fschedule->setTimezone(new \DateTimeZone('GMT'));
        $fschedule->setTime($ftime[0],$ftime[1]);
        $tschedule = clone $now;
        $tschedule->setTimezone(new \DateTimeZone('GMT'));
        $tschedule->setTime($ttime[0],$ttime[1]);
        if($fschedule->getTimestamp()>$tschedule->getTimestamp()) $tschedule->add(new \DateInterval('P1D'));
        $flschedule = clone $fschedule;
        if(isset($uoffset)&&$uoffset) {
          if($uoffset>0) {
            $flschedule->add(new \DateInterval('PT'.$uoffset.'M'));
          } else {
            $flschedule->sub(new \DateInterval('PT'.(-1*$uoffset).'M'));
          }
        }
        if($flschedule->format('d')>$fschedule->format('d')) {
          $flschedule->sub(new \DateInterval('P1D'));
          $fschedule->sub(new \DateInterval('P1D'));
          $tschedule->sub(new \DateInterval('P1D'));
        } elseif($flschedule->format('d')<$fschedule->format('d')) {
          $flschedule->add(new \DateInterval('P1D'));
          $fschedule->add(new \DateInterval('P1D'));
          $tschedule->add(new \DateInterval('P1D'));
        }
        if($now->getTimestamp()>$fschedule->getTimestamp()||(($udays!='')&&!in_array(strtolower($flschedule->format('D')),$days))) {
          $flschedule->add(new \DateInterval('P1D'));
          $fschedule->add(new \DateInterval('P1D'));
          if($udays!='') {
            while(!in_array(strtolower($flschedule->format('D')),$days)) {
              $flschedule->add(new \DateInterval('P1D'));
              $fschedule->add(new \DateInterval('P1D'));
            }
          }
        }
        $schedule=$fschedule->getTimestamp();
        for($i=1; $i<=$user_cnt; $i++) {
          $auto=getDB('conf_'.$roomid, 'user_'.$i.'/auto')=='true';
          $delay=getDB('conf_'.$roomid, 'user_'.$i.'/delay');
          if($auto&&($udays!='')) {
            $result[$roomid][]=array('user' => $i, 'group' => '', 'time' => $schedule-$delay);
          }
        }
        $group_cnt=getDB('conf_'.$roomid, 'groups');
        $room['groups'] = array();
        for($i=1; $i<=$group_cnt; $i++) {
          $groupid=getDB('conf_'.$roomid, 'group_'.$i.'/id');
          $grp_cnt=getDB('group_'.$groupid, 'users');
          for($j=1; $j<=$grp_cnt; $j++) {
            $found = false;
            $gchannel=getDB('group_'.$groupid, 'user_'.$j.'/chan');
            for($k=1; $k<=$user_cnt; $k++) {
              $uchannel=getDB('conf_'.$roomid, 'user_'.$k.'/chan');
              if($uchannel==$gchannel) {
                $found=true;
                break;
              }
            }
            if(!$found) {
              $auto=getDB('group_'.$groupid, 'user_'.$j.'/auto')=='true';
              $delay=getDB('group_'.$groupid, 'user_'.$j.'/delay');
              if($auto&&($udays!='')) {
                $result[$roomid][]=array('user' => $j, 'group' => $groupid, 'time' => $schedule-$delay);
              }
            }
          }
        }
      }
    }
    return $result;
  }

  public function getSchedulePersistentRooms($now = null) {
    return self::_getSchedulePersistentRooms($now);
  }

  public function schedulePersistentRooms($now = null) {
    $schedule = self::_getSchedulePersistentRooms($now);
    $result=true;
    foreach($schedule as $roomid => $room) {
      foreach($room as $entry) {
        $result&=self::makeCall($roomid, $entry['user'], $entry['group'], $entry['time']);
      }
    }
    return $result;
  }

  public function schedulePersistentRoom($roomid, $now = null) {
    $schedule = self::_getSchedulePersistentRooms($now);
    $result=false;
    if(isset($schedule[$roomid])) {
      $result=true;
      $room=$schedule[$roomid];
      foreach($room as $entry) {
        $result&=self::makeCall($roomid, $entry['user'], $entry['group'], $entry['time']);
      }
    }
    return $result;
  }

}

?>
