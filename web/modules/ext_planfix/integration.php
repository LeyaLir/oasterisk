<?php

namespace ext_planfix\integration;

class Module {

  public function check() {
    global $modules;
    global $permissions;
    global $ami;
    $result = true;
    if(isset($ami)) $result &= in_array('dialing', $permissions['privs']);
    $result &= checkLicense('oasterisk-planfix');
    return $result;
  }

  public function register() {
    $result = array("path" => 'integration', "menu" => null, "namespace" => 'planfix');
    return $result;
  }

  public function agi() {
    global $agi;
    $calltype='';
    if(isset($_GET['in'])) {
      $calltype='in';
    }
    if(isset($_GET['out'])) {
      $calltype='out';
    }
    if(isset($_GET['contact'])) {
      self::getContactInfo();
    } else if(isset($_GET['record'])) {
      self::startRecord();
    } else if(isset($_GET['start'])) {
      self::sendEvent('INCOMING',$calltype);
    } else if(isset($_GET['answer'])) {
      self::sendEvent('ACCEPTED',$calltype);
    } else if(isset($_GET['end'])) {
      self::sendEvent('COMPLETED',$calltype);
    }
  }

  public function json() {
    global $permissions;
    global $ami;
    $result = array();
    switch($_GET['json']) {
      case "planfix": {
        $apitoken=getDB('integration/planfix','localtoken');
        if(isset($_POST['token'])&&($_POST['token']==$apitoken)) {
          $completed=FALSE;
          if(isset($_POST['cmd'])) {
            switch($_POST['cmd']) {
              case 'makeCall': {
                $completed=self::makeCall($_POST['from'],$_POST['to']);
              } break;
            }
          }
          if(!$completed) {
            http_response_code(400);
            $result=array('error' => "Invalid parameters");
          }
        } else if(isset($_GET['uuid'])) {
          self::sendRecord();
        } else {
          http_response_code(401);
          $result=array('error' => "Invalid token");
        }
      } break;
    }
    return $result;
  }

  public static function send_request($command, $data) {
    global $agi;
    $planfixapi=getDB('integration/planfix','apiurl');
    $planfixtoken=getDB('integration/planfix','token');
    $url = $planfixapi;
    $data['cmd']=$command;
    $data['planfix_token']=$planfixtoken;
    $req = http_build_query($data);
    $options = array(
            'http' => array(
                    'header'  => "Content-type: application/x-www-form-urlencoded\r\n"
                                ."Content-Length: " . strlen($req) . "\r\n",
                    'method'  => 'POST',
                    'content' => $req
            )
    );
    $context  = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    if ($result === FALSE) { return FALSE; }
    if(isset($agi)) {
      $agi->verbose('Request data '.print_r($req,true),4);
      $agi->verbose('Request result '.$result,4);
    }
    return json_decode($result);
  }

  public static function mapCallerID($callerid) {
    $extnumsimple=getDB('integration/planfix','simplemap');
    $extnum=array();
    $extcount=getDB('integration/planfix','mapcount');
    for($i=0; $i<$extcount; $i++) {
      $key=rawurldecode(getDB('integration/planfix','mapkey'.$i));
      $value=rawurldecode(getDB('integration/planfix','mapval'.$i));
      $extnum[$key]=$value;
    }
    if($extnumsimple) {
      if((strlen($callerid)>2)&&(substr($callerid,0,2)=='00')) {
        $callerid='+'.substr($callerid,2);
      } else if((strlen($callerid)>13)&&(substr($callerid,0,3)=='810')) {
        $callerid='+'.substr($callerid,3);
      } else if((strlen($callerid)>10)&&($callerid[0]==8)) {
        $callerid='+7'.substr($callerid,1);
      } else if((strlen($callerid)>10)&&($callerid[0]==7)) {
        $callerid='+'.$callerid;
      } else {
        if(isset($extnum[strlen($callerid)])) {
          $callerid=$extnum[strlen($callerid)].$callerid;
        }
      }
    } else {
      foreach($extnum as $regex => $replace) {
        if(preg_match('/'.$regex.'/', $callerid)) {
          $callerid = preg_replace('/'.$regex.'/', $replace,  $callerid);
        }
      }
    }
    return $callerid;
  }

  public static function getContactInfo() {
    global $agi;
    $agi->set_variable('CALL_TO','');
    $callerid=self::mapCallerID($agi->get_variable('CALLERID(num)', TRUE));
    $agi->verbose('Set request callerid to '.$callerid,4);
    $answer = self::send_request('contact', array('phone' => $callerid));

    if(isset($answer->contact_name)) {
      $agi->set_variable('CALLERID(name)',$answer->contact_name);
      $agi->verbose('Set caller id to '.$answer->contact_name,2);
    } else {
      $agi->verbose('No such contact as '.$callerid.' in PlanFix',2);
    }

    if(isset($answer->responsible)) {
      if(isset($map[$answer->responsible])) $answer->responsible=$map[$answer->responsible];
      $agi->set_variable('CALL_TO',$answer->responsible);
      $agi->verbose('Set CALL_TO to '.$answer->responsible,3);
    } else {
      $agi->verbose('No responsible to '.$callerid.' in PlanFix',3);
    }
  }

  public static function sendEvent($eventtype, $calltype) {
    global $agi;
    $localurl=getDB('integration/planfix','localurl');
    $uniqueid = $agi->get_variable('UNIQ', TRUE);
    if(strlen($uniqueid)==0) {
      $uniqueid = $agi->get_variable('UNIQUEID', TRUE);
    }
    $extid = explode('&',$agi->get_variable('CALL_TO', TRUE));

    $agi->verbose('Send event '.$eventtype.' with mode '.$calltype.' uid '.$uniqueid,4);

//$map = array_flip($map);
//if(isset($map[$extid])) $extid=$map[$extid];


    $trunknum = trim($agi->get_variable('TRUNK_NUMBER', TRUE)); //outgoing trunk phone number
    if(strlen($trunknum)==0) {
      $trunknum = $agi->get_variable('DIVER', TRUE);
      if(strlen($trunknum)==0) {
        $trunknum = trim($agi->get_variable('CALLERID(DNID)', TRUE));
      }
    }
    $clientnum = ''; //client phone number
    $internalnum = ''; //interal phone number

    if(($eventtype=='INCOMING')&&($calltype=='out')) $eventtype='OUTGOING';

    if($eventtype == 'OUTGOING') {
      $callerid=$agi->get_variable('CALLERID(num)', TRUE);
      if(strpos($callerid,'*')!==false) {
        $callerid = str_replace('*','.',$callerid);
        $agi->set_variable('CALLERID(num)',$callerid);
      }
      $agi->set_variable('_AEXT',implode('&',$extid));
      $agi->set_variable('_UNIQ',$uniqueid);
      $agi->set_variable('_CLRID',$callerid);
      $agi->set_variable('_DIVER',$trunknum);
    }

    if($eventtype == 'INCOMING') {
      $callerid=self::mapCallerID($agi->get_variable('CALLERID(num)', TRUE));
      $agi->set_variable('_AEXT',implode('&',$extid));
      $agi->set_variable('_UNIQ',$uniqueid);
      $agi->set_variable('_CLRID',$callerid);
      $agi->set_variable('_DIVER',$trunknum);
    }

    $dialednum = '';
    if($eventtype == 'ACCEPTED') {
      $partyid=$agi->get_variable('CALLERID(num)', TRUE);
      $extid = explode('&',$agi->get_variable('AEXT', TRUE));
      $callerid = $agi->get_variable('CLRID', TRUE);
      $dialednum = $agi->get_variable('DIALEDPEERNUMBER', TRUE);
      $dialednuma = explode('/',$dialednum);
      $dialednum = array_pop($dialednuma);
    }

    if($eventtype != 'COMPLETED') {
      $agi->verbose('Set event request to '.$callerid,4);
    } else {
/*      $currentcaller=$agi->get_variable('CLRID', TRUE);
      $realcaller=$agi->get_variable('CALLERID(num)', TRUE);
      if(strpos($currentcaller,'*')!==false) {
        $currentcaller = str_replace('*','.',$callerid);
      }
      if(strpos($realcaller,'*')!==false) {
        $realcaller = str_replace('*','.',$callerid);
      }*/
    }

    $duration = 0;
    $dialstatus = '';

    $extdata = array();
    if($eventtype == 'COMPLETED') {
      $extid = explode('&',$agi->get_variable('AEXT', TRUE));
      $callerid = $agi->get_variable('CLRID', TRUE);
      $duration = $agi->get_variable('DIALEDTIME', TRUE);
      $dialstatus = $agi->get_variable('DIALSTATUS', TRUE);
      $dialednum = $agi->get_variable('DIALEDPEERNUMBER', TRUE);
      $dialednuma = explode('/',$dialednum);
      $dialednum = array_pop($dialednuma);
      $agi->verbose('Dialed num is '.$dialednum,3);

      //CHANUNAVAIL | CONGESTION | BUSY | NOANSWER | ANSWER | CANCEL | HANGUP
      if($calltype=='in') {
        if($dialstatus=='ANSWER') $dialstatus = 'Success';
        else $dialstatus='Missed';
      } else {
        if($dialstatus=='ANSWER') $dialstatus = 'Success';
        elseif($dialstatus=='BUSY') $dialstatus = 'Busy';
        elseif($dialstatus=='CHANUNAVAIL') $dialstatus = 'NotAvaliable';
        elseif($dialstatus=='CONGESTION') $dialstatus = 'NotAvaliable';
        elseif($dialstatus=='NOANSWER') $dialstatus = 'NotAvaliable';
        else $dialstatus='NotAllowed';
      }

      $is_recorded = TRUE; //strlen(trim($agi->get_variable('MIXMONITOR_FILENAME', TRUE)))>0;

      $agi->verbose('Set recorded to '.($is_recorded?'true':'false'),4);

      $extdata['duration'] = $duration;
      $extdata['status'] = $dialstatus;
      $extdata['is_recorded'] = $is_recorded;
//      if(file_exists('/var/spool/asterisk/monitor/'.$uniqueid.'.mp3')?1:0) {
//      if('is_recorded') {
//        $data['record_link']=$localurl.'/recording/'.$uniqueid.'.mp3';
//      }
    }

    foreach($extid as $ext) {
      //detect external and internal phone numbers
      if($calltype=='in') {
        $clientnum = $callerid;
        $internalnum = $ext;
      } else {
        $internalnum = $callerid;
        $clientnum = $ext;
      }

      if($eventtype=='ACCEPTED') {
        if($ext!=$dialednum) {
          $agi->verbose('Cancel for '.$ext.' dialed for '.$dialednum,3);
          $data = array('type' => $calltype, 'event'=>'COMPLETED', 'phone' => $clientnum, 'diversion' => $trunknum, 'ext' => $internalnum, 'callid' => $uniqueid, 'duration' => 0, 'status' => 'Cancelled', 'is_recorded' => 0);
        } else {
          $agi->verbose('Answer for '.$ext,3);
          $data = array('type' => $calltype, 'event'=>$eventtype, 'phone' => $clientnum, 'diversion' => $trunknum, 'ext' => $internalnum, 'callid' => $uniqueid);
        }
      } else {
        if($eventtype=='COMPLETED') {
          $agi->verbose('Ext is '.$ext,3);
          if(($ext!=$dialednum)&&($dialednum!='')) $ext='';
        }
        $data = array('type' => $calltype, 'event'=>$eventtype, 'phone' => $clientnum, 'diversion' => $trunknum, 'ext' => $internalnum, 'callid' => $uniqueid)+$extdata;
      }

      if($ext!='') {
        $agi->verbose('Send '.$eventtype.' event as '.$calltype.' call. External phone '.$clientnum.', Internal phone '.$internalnum,3);
        if($eventtype == 'COMPLETED') {
          $agi->verbose('Completion status '.$dialstatus.' with duration '.$duration.' access from '.$localurl.'/recording/'.$uniqueid.'.mp3',3);
          $agi->verbose('Completion data '.http_build_query($data),4);
        }
        $answer = self::send_request('event', $data);
      }
    }
  }

  public static function sendRecord() {
    global $agi;
    global $pftoken;
    global $pfurl;
    $pfurl=rawurldecode($_GET['pfurl']);
    $pftoken=rawurldecode($_GET['token']);
    $localurl=rawurldecode($_GET['localurl']);
    $uniqueid = $_GET['uuid'];
    $record = $localurl.'/recording/'.$uniqueid.'.mp3';
    $answer = self::send_request('record', array('callid' => $uniqueid, 'record_link' => $record, 'is_temp' => 0));
    return $answer;
  }

  public static function startRecord() {
    global $agi;
    $login=getDB('integration/planfix','user');
    $passwd=getDB('integration/planfix','userpwd');
    $localurl=getDB('integration/planfix','localurl');
    $pfurl=getDB('integration/planfix','apiurl');
    $pftoken=getDB('integration/planfix','token');
    $uniqueid = $agi->get_variable('UNIQ', TRUE);
    if($uniqueid == '') {
      $uniqueid = $agi->get_variable('UNIQUEID', TRUE);
    }
    $agi->exec('MixMonitor',array($uniqueid.'.wav','','/usr/bin/ast2mp3 '.$uniqueid.' '.$login.' '.$passwd.' '.rawurlencode($localurl)));
    $agi->verbose('Start record for call '.$uniqueid,3);
  }

  public static function makeCall($from, $to) {
    global $ami;
    $context=getDB('integration/planfix','context');
    $sipdomain=getDB('integration/planfix','domain');
    if(strpos($from,'@')!==FALSE) {
      $pos = strpos($from,'@');
      $sipdomain = substr($from, $pos+1);
      $from = substr($from, 0, $pos);
    }
    $to=self::mapCallerID($to);
    $ami->Originate('SIP/'.$from, $to, $context, 1, NULL, NULL, 30000, '"'.$from.'" <'.str_replace('.','*',$from).'>', array('SIPDOMAIN='.$sipdomain,'__SIPADDHEADER51=Alert-Info: info=ringAutoAnswer') ,NULL,TRUE);
    return TRUE;
  }

}
?>
