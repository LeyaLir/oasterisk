<?php

require 'asterisk/IniReader.php';
require 'asterisk/IniReadingException.php';
require 'asterisk/IniWriter.php';
require 'asterisk/IniWritingException.php';
require 'asterisk/ExtenReader.php';
require 'asterisk/ExtenWriter.php';
require 'asterisk/ModuleReader.php';
require 'asterisk/ModuleWriter.php';
require 'asterisk/phpagi-asmanager.php';

use Piwik\Ini\IniReader;
use Piwik\Ini\IniWriter;
use Piwik\Ini\ExtenReader;
use Piwik\Ini\ExtenWriter;
use Piwik\Ini\ModuleReader;
use Piwik\Ini\ModuleWriter;

/*$reader = new ExtenReader();

$data = $reader->readFile('/etc/asterisk/sip.conf');

$desc = $reader->readComments('/etc/asterisk/sip.conf');

$writer = new ExtenWriter();

$writer->comments = $desc;*/

//echo $writer->writeToString($data);

//print_r($data);

$internal_priveleges = array(
 'system_info' => array('read' => array('system','call','reporting'), 'write' => array('system','reporting')),
 'system_control' => array('read' => array('system','call','reporting'), 'write' => array('system','call','reporting')),
 'realtime' => array('read' => array('dtmf','cc','aoc','user'), 'write' => array()),
 'agent' => array('read' => array('agent'), 'write' => array('agent')),
 'dialing' => array('read' => array('call','dtmf','cc',), 'write' => array('originate','call')),
 'message' => array('read' => array('user'), 'write' => array('message')),
 'settings_reader' => array('read' => array('system','config','reporting'), 'write' => array('reporting')),
 'settings_writer' => array('read' => array('system','config','reporting'), 'write' => array('reporting','system','config')),
 'dialplan_reader' => array('read' => array('system','dialplan','reporting'), 'write' => array('reporting')),
 'dialplan_writer' => array('read' => array('system','dialplan','reporting'), 'write' => array('reporting','system','config')),
 'security_reader' => array('read' => array('security'), 'write' => array()),
 'security_writer' => array('read' => array('security'), 'write' => array('config')),
 'cdr' => array('read' => array('cdr','log'), 'write' => array()),
 'invoke_commands' => array('read' => array('agi'), 'write' => array('command','agi', 'aoc', 'user')),
 'debug' => array('read' => array('verbose'), 'write' => array())
);

$internal_roles = array(
 'full_control' => array('privs' => array('system_info','system_control','settings_reader','settings_writer','dialplan_reader','dialplan_writer','security_reader','security_writer','cdr','invoke_commands','realtime','dialing','message','agent','debug'), 'scope' => null),
 'admin' => array('privs' => array('settings_reader','settings_writer','dialplan_reader','dialplan_writer','security_reader','security_writer','cdr'), 'scope' => null),
 'technician' => array('privs' => array('settings_reader','settings_writer','dialplan_reader','dialplan_writer'), 'scope' => null),
 'operator' => array('privs' => array('system_info','realtime','invoke_commands','dialing','message','agent'), 'scope' => null),
 'agent' => array('privs' => array('system_info','realtime','invoke_commands','agent'), 'scope' => null),
 'manager' => array('privs' => array('system_info', 'cdr'), 'scope' => null)
);

function fingerprint($filename) {
  $result = $filename;
  if($filename[0]=='/') {
    $afilename=$_SERVER['DOCUMENT_ROOT'].$filename;
  } else {
    $afilename=$_SERVER['DOCUMENT_ROOT'].'/'.$filename;
  }
  if(file_exists($afilename)) {
    $fingerprint=date('YmdHis',fileatime($afilename));
    $result = substr($filename, 0, strrpos($filename, '.')).'%23'.$fingerprint.substr($filename, strrpos($filename, '.'));
  }
  return $result;
}

function expandSection($data, $section, $nestedonly=false) {
  $result = array();
  if(isset($data[$section])) {
    if($nestedonly==false) $result = array_merge($result, $data[$section]);
    if(isset($data[$section]['@templates'])) {
      foreach($data[$section]['@templates'] as $tpl => $tpltype) {
        if($tpltype=='inherited') $result = array_merge( expandSection($data, $tpl), $result);
      }
      unset($data[$section]['@templates']);
    }
  }
  return $result;
}

function getAsteriskPeers($peerEvent) {
  $peers = array();
  if(isset($peerEvent['Event'])&&($peerEvent['Event']=='PeerlistComplete'))
  foreach($peerEvent['events'] as $event) {
    if($event['Event']=='PeerEntry') {
      $peer = array();
      $peer['type']=$event['Channeltype'];
      $peer['login']=$event['ObjectName'];
      $peer['name']=$event['Description'];
      $peer['realtime']=isset($event['RealtimeDevice'])&&($event['RealtimeDevice']=='yes');
      $peer['number']=$event['Accountcode'];
      $peer['ip']=$event['IPaddress'];
      preg_match('/([A-Z]+).*$/',strtoupper($event['Status']),$match);
      $peer['status']=$match[1];
      $peers[]=$peer;
    }
  }
  return $peers;
}

function getAsteriskUsers() {
  $users = array();
  foreach(getModulesByNameSpace('channel/user') as $module)
    $users = array_merge($users, $module->getUsers());
  return $users;
}

function getAsteriskCalls() {
  global $ami;
  $calls = array();
//  $calls[] = array('id' => '123456', 'from' => 555345, 'to' => '+79322009652', 'start' => time()-3776);
  $channels = $ami->send_request('CoreShowChannels', array());
  //error_log(print_r($channels['events'],true));
  foreach($channels['events'] as $channel) {
    if($channel['CallerIDName']!="<unknown>") {
      $call = array();
      $call['id'] = $channel['Channel'];
      $call['from'] = $channel['CallerIDName'];
      $call['from-id'] = $channel['CallerIDNum'];
      $call['to'] = $channel['ConnectedLineName'];
      $call['to-id'] = $channel['ConnectedLineNum'];
      if($call['to-id']=='<unknown>') {
        $call['to'] = $channel['Exten'];
        $call['to-id'] = $channel['Exten'];
      }
      $duration = explode(':',$channel['Duration']);
      $call['start'] = time()-($duration[0]*60*60+$duration[1]*60+$duration[2]);
      $calls[]=$call;
    }
  }
  return $calls;
}

function getAsteriskRegisters() {
  $trunks = array();
  $trunks[] = array('name' => 'rostelecom', 'number' => '086', 'status' => 'AVALIABLE', 'count' => 1, 'avail' => 10);

  return $trunks;
}

function getCommandPriv($command) {
  if(@preg_match('/.*\(Priv:\s([\<\>a-z,]*)\)/',$command, $priv)) {
    return array_flip(explode(',',$priv[1]));
  }
  return array();
}

function getCommands() {
  global $ami;

  $commands = array_keys($ami->ListCommands());
  unset($commands['Response']);
  unset($commands['ActionID']);
  return $commands;
}

function getRole($role) {
  global $internal_roles;
  $result = null;
  if(isset($internal_roles[$role])) $result = $internal_roles[$role];
  else {
    $role_cnt=getDB('role_persist', 'count');
    for($i=1; $i<=$role_cnt; $i++) {
      $role_id=getDB('role_persist', 'role_'.$i.'/id');
      if($role_id==$role) {
        $result['id']=$role_id;
        $result['title']=getDB('role_persist', 'role_'.$i.'/title');
        $result['privs']=array();
        $result['scope']=null;
        $privs_count=getDB('role_persist', 'role_'.$i.'/privs/count');
        for($j=1;$j<=$privs_count; $j++) {
          $result['privs'][]=getDB('role_persist', 'role_'.$i.'/privs/priv_'.$j);
        }
        $scopes_count=getDB('role_persist', 'role_'.$i.'/scope/count');
        if($scopes_count>0) $result['scope']=array();
        for($j=1;$j<=$scopes_count; $j++) {
          $result['scope'][]=getDB('role_persist', 'role_'.$i.'/scope/scope_'.$j);
        }
        break;
      }
    }
  }
  return $result;
}

function getDB($family, $key) {
  global $ami;
  global $agi;
  if(isset($agi)) {
    $result = $agi->database_get($family, $key);
  } else {
    $result = $ami->DBGet($family, $key);
  }
  return $result;
}

function setDB($family, $key, $value) {
  global $ami;
  global $agi;
  if(isset($agi)) {
    $result = $agi->database_put($family, $key, $value);
  } else {
    $parameters = array('Family' => $family, 'Key' => $key, 'Val' => $value);
    $result = $ami->send_request('DBPut', $parameters);
  }
  return $result['Response']=='Success';
}

function deltreeDB($family) {
  global $ami;
  global $agi;
  if(isset($agi)) {
    $result = $agi->database_deltree($family);
  } else {
    $parameters = array('Family' => $family);
    $result = $ami->send_request('DBDelTree', $parameters);
  }
  return $result['Response']=='Success';
}

function delDB($family, $Key) {
  global $ami;
  global $agi;
  if(isset($agi)) {
    $result = $agi->database_del($family, $key);
  } else {
    $parameters = array('Family' => $family, 'Key' => $key);
    $result = $ami->send_request('DBDel', $parameters);
  }
  return $result['Response']=='Success';
}

function getRoles() {
  global $internal_roles;
  $result = array_flip(array_keys($internal_roles));
  foreach($result as $k => $v) {
    $result[$k]='';
  }
  $role_cnt=getDB('role_persist', 'count');
  for($i=1; $i<=$role_cnt; $i++) {
    $result[getDB('role_persist', 'role_'.$i.'/id')]=getDB('role_persist', 'role_'.$i.'/title');
  }
  return $result;
}

function expandPrivs($privs) {
  global $internal_priveleges;
  $read = array();
  $write = array();
  foreach($privs as $priv) {
    if(isset($internal_priveleges[$priv])) {
      $read = array_merge($read, array_flip($internal_priveleges[$priv]['read']));
      $write = array_merge($write, array_flip($internal_priveleges[$priv]['write']));
    }
  }
  return array('read' => array_keys($read), 'write' => array_keys($write));
}

function getPermissions($login) {
  global $internal_priveleges;
  global $internal_roles;
  $result = array('name' => null, 'role' => null, 'privs' => array(), 'scope' => null, 'zones' => null);
  $reader = new ExtenReader();
  $data = $reader->readFile('/etc/asterisk/manager.conf');
  $comments = $reader->readComments('/etc/asterisk/manager.conf');
  if(isset($data[$login])) {
    $result['name'] = isset($comments[$login][';title'])?$comments[$login][';title']:$login;
    if(isset($data[$login][';role'])) {
      $result['role'] = $data[$login][';role'];
      $roleinfo = getRole($result['role']);
      if($roleinfo) {
        $result['privs'] = $roleinfo['privs'];
        $result['scope'] = $roleinfo['scope'];
        $result['rolename'] = $result['role'];
        if(isset($roleinfo['title'])) $result['rolename']=$roleinfo['title'];
      } else {
        $result['role'] = null;
      }
    }
    if($result['role']==null) {
      $read = array();
      $write = array();
      if(isset($data[$login][';read'])) $read = explode(',',$data[$login][';read']);
      if(isset($data[$login][';write'])) $write = explode(',',$data[$login][';write']);
      $allprivs = expandPrivs(array_keys($internal_priveleges));
      if(in_array('all',$read)) {
        $read = $allprivs['read'];
      }
      if(in_array('all',$write)) {
        $write = $allprivs['write'];
      }
      foreach($internal_roles as $rolename=>$role) {
        $roleprivs = expandPrivs($role['privs']);
        if((count(array_intersect($read,$roleprivs['read']))==count($roleprivs['read']))&&(count(array_intersect($write,$roleprivs['write']))==count($roleprivs['write']))) {
          $read = array_diff($read, $roleprivs['read']);
          $write = array_diff($write, $roleprivs['write']);
          $result['role']=$rolename;
          break;
        }
      }
    }
    if(isset($result['role'])) {
      $roleinfo = getRole($result['role']);
      if($roleinfo) {
        $result['privs'] = $roleinfo['privs'];
        $result['scope'] = $roleinfo['scope'];
        $zonemodule = getModuleByNameSpace('core/seczones');
        if($zonemodule) {
          $result['zones']=$zonemodule->getCurrentSeczones();
        }
        $result['rolename'] = $result['role'];
        if(isset($roleinfo['title'])) $result['rolename']=$roleinfo['title'];
        $result['rolename']=$roleinfo['title'];
      } else {
        $result['role'] = null;
      }
    }
  }
  return $result;
}

function checkScope($location) {
  global $permissions;
  if($permissions['scope']==null) return true;
  $result = false;
  foreach($permissions['scope'] as $scope) {
    $result = strpos($location,$scope)===0;
    if($result!=false) break; //some optimisation for CPU Branch Prediction Unit, against slow 'if($result)' one - rare operation must be NOT check, common operation - sctrict check in loops
  }
  return $result;
}

function checkPriv($priv) {
  global $permissions;
  $result=in_array($priv, $permissions['privs']);
  return $result;
}

function checkEffectivePriv($class, $object, $priv) {
  global $permissions;
  $result = false;
  $zonemodule = getModuleByNameSpace('core/seczones');
  if($object&&$zonemodule) {
    $privs=$zonemodule->getEffectivePrivs($class, $object);
    if(isset($privs[$priv])) $result=($privs[$priv]!=false);
  } else {
    $result=in_array($priv, $permissions['privs']);
  }
  return $result;
}

function getAsteriskModules() {
  global $ami;
  global $cache;
  $modules = $cache->get('modules');
  if(!$modules) {
    $modules = array();
    $modules['autoload']=false;
    $modules['pbx'] = array();
    $modules['resource'] = array();
    $modules['application'] = array();
    $modules['function'] = array();
    $modules['channel'] = array();
    $modules['codec'] = array();
    $modules['format'] = array();
    $modules['bridge'] = array();
    $modules['cdr'] = array();
    $modules['cel'] = array();
    if ($dh = opendir('/usr/lib/asterisk/modules')) {
      while (($file = readdir($dh)) !== false) {
        if(($file!='..')&&($file!='.')) {
          $pos=strpos($file,'_');
          $prefix=substr($file,0,$pos);
          $file=substr($file,$pos+1,-3);
          switch($prefix) {
            case "res": $modules['resource'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "pbx": $modules['pbx'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "app": $modules['application'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "func": $modules['function'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "chan": $modules['channel'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "codec": $modules['codec'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "format": $modules['format'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "bridge": $modules['bridge'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "cdr": $modules['cdr'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            case "cel": $modules['cel'][$file]=array('loaded'=>null,'mode'=>'unknown'); break;
            default: $modules['other'][$file]=array('loaded'=>null,'mode'=>'unknown', 'prefix'=>$prefix);
          }
        }
      }
      closedir($dh);
    }
    $reader = new ModuleReader();
    $data = $reader->readFile('/etc/asterisk/modules.conf');
    $modules['autoload']=($data['modules'][';autoload']=='yes');
    foreach($modules as $class => $value) {
      if($class!='autoload')
      foreach(array_keys($modules[$class]) as $module) {
        $modulename=$module;
        switch($class) {
          case "pbx": $modulename='pbx_'.$modulename; break;
          case "resource": $modulename='res_'.$modulename; break;
          case "application": $modulename='app_'.$modulename; break;
          case "function": $modulename='func_'.$modulename; break;
          case "channel": $modulename='chan_'.$modulename; break;
          case "codec": $modulename='codec_'.$modulename; break;
          case "format": $modulename='format_'.$modulename; break;
          case "bridge": $modulename='bridge_'.$modulename; break;
          case "cdr": $modulename='cdr_'.$modulename; break;
          case "cel": $modulename='cel_'.$modulename; break;
          default: $modulename=$modules[$class][$module]['prefix'].'_'.$modulename;
        }
        $checkstate=$ami->ModuleCheck($modulename);
        $modules[$class][$module]['loaded']=($checkstate['Response']=='Success');
        $modules[$class][$module]['version']=($checkstate['Response']=='Success')?($checkstate['Version']):null;
        if(isset($data['modules'][$modulename.'.so'])) $modules[$class][$module]['mode']=$data['modules'][$modulename.'.so'];
      }
    }
    $sorted=array();
    foreach($data['modules'] as $module => $state) {
      if($module!=';autoload') {
        $pos=strpos($module,'_');
        $prefix=substr($module,0,$pos);
        $file=substr($module,$pos+1,-3);
        switch($prefix) {
          case "res": if(isset($modules['resource'][$file])) $sorted['resource'][$file]=array(); break;
          case "pbx": if(isset($modules['pbx'][$file])) $sorted['pbx'][$file]=array(); break;
          case "app": if(isset($modules['application'][$file])) $sorted['application'][$file]=array(); break;
          case "func": if(isset($modules['function'][$file])) $sorted['function'][$file]=array(); break;
          case "chan": if(isset($modules['channel'][$file])) $sorted['channel'][$file]=array(); break;
          case "codec": if(isset($modules['codec'][$file])) $sorted['codec'][$file]=array(); break;
          case "format": if(isset($modules['format'][$file])) $sorted['format'][$file]=array(); break;
          case "bridge": if(isset($modules['bridge'][$file])) $sorted['bridge'][$file]=array(); break;
          case "cdr": if(isset($modules['cdr'][$file])) $sorted['cdr'][$file]=array(); break;
          case "cel": if(isset($modules['cel'][$file])) $sorted['cel'][$file]=array(); break;
          default: if(isset($modules['other'][$file])) $sorted['other'][$file]=array();
        }
      }
    }
    foreach($sorted as $class => $arr) {
      $modules[$class]=array_replace($sorted[$class],$modules[$class]);
    }
    $cache->set('modules',$modules,60);
  }
  return $modules;
}

function getDateDiff(&$datea, &$dateb) {
  return abs($dateb->getTimestamp()-$datea->getTimestamp());
}

function getSlaveDevice($path) {
  $slave = array();
  $d = dir($path.'/slaves');
  while(false !== ($e = $d->read())) {
    if(($e != '.')&&($e != '..')) {
      $slave[] = $e;
    }
  }
  $d->close();
  return $slave;
}

function getHDDSerial($path) {
  $output=array();
  $params=array();
  exec('udevadm info "'.$path.'"',$output);
  foreach($output as $k) {
    $v = explode('=',$k);
    if(count($v)==2) {
      $p = explode(':',$v[0]);
      $param = trim($p[1]);
      $params[$param]=$v[1];
    }
  }
  $serial = NULL;
  if(isset($params['ID_SERIAL_SHORT']))
    $serial = array($params['ID_SERIAL_SHORT']);
  elseif(isset($params['ID_SERIAL']))
    $serial = array($params['ID_SERIAL']);
  $isdm = isset($params['DM_NAME']);
  $ismd = isset($params['MD_NAME']);
  if(($serial==NULL)&&($isdm||$ismd)) {
    $path = "/sys".$params['DEVPATH'];
    $devs = getSlaveDevice($path);
    $serial = array();
    foreach($devs as $dev) {
      $serial = array_merge($serial, getHDDSerial('/dev/'.$dev));
    }
    $serial = array_unique($serial);
  }
  return $serial;
}

function getRootSerial() {
  $file = fopen('/proc/mounts', 'r');
  $root = "/dev/sda";
  if($file) {
    while(($line = fgets($file)) !==false) {
      $data = explode(' ',$line);
      if($data[1] == '/') $root = $data[0];
    }
    fclose($file);
  }
  return getHDDSerial($root);
}

function checkLicense($module_name) {
  return true;
}

function getLicenseInfo($module_name) {
  $serial = getRootSerial();
  $info = null;
  if(file_exists(dirname(__DIR__).'/licensing/'.$module_name.'.crt')) {
    $crt = openssl_x509_read(file_get_contents(dirname(__DIR__).'/licensing/'.$module_name.'.crt'));
    $data = openssl_x509_parse($crt);
    $info['org']=$data['subject']['O'];
    $info['serial']=$data['subject']['serialNumber'];
    $info['from']=new \DateTime('@'.$data['validFrom_time_t']);
    $info['to']=new \DateTime('@'.$data['validTo_time_t']);
  }
  return $info;
}

function createRequest($module_name) {
  $dn = array(
    "countryName" => "RU",
    "name" => $module_name,
    "serialNumber" => implode(',', getRootSerial())
  );

  $privkey = openssl_pkey_new();
  $csr = openssl_csr_new($dn, $privkey);

  openssl_csr_export($csr, $csrout);
  return $csrout;
}

?>
