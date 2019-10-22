<?php

set_include_path(get_include_path() . PATH_SEPARATOR . dirname(__DIR__));

session_start();

preg_match('/([a-zA-Z0-9\-\/]*).*/',$_SERVER['REQUEST_URI'],$match);
$location = $match[1];
if(!isset($_GET['json'])||($location!='/')) {
 $location=substr($location,1);
}
unset($match);

require 'asterisk/asterisk.php';
require 'web/modules.php';
require 'web/menus.php';

$managecmds = array();
$permissions = array();

function startProcessing() {
  global $ami;
  global $cache;
  global $managecmds;
  global $permissions;
  global $modules;
  global $webmodules;
  global $location;
  $ami = new AGI_AsteriskManager();
  if(!$ami->connect('127.0.0.1',$_SESSION['login'],$_SESSION['passwd'])) {
    error_log('not connected');
    $ami = null;
    unset($ami);
  }
  $cache = new Memcached;
  $cache->addServer('localhost',0);

  if(isset($ami)) {
    $managecmds = $ami->listCommands();
    array_shift($managecmds);
    array_shift($managecmds);
    $managecmds=array_keys($managecmds);
    if(!isset($_SESSION['permissions'])) $_SESSION['permissions']=getPermissions($_SESSION['login']); //Cache effective permissions to session
    $permissions=$_SESSION['permissions'];
//unset($_SESSION['permissions']); // Debug: disable permissions caching
    $modules = getAsteriskModules();
    $webmodules = getModules();
    if(!isset($_GET['json'])) {
      if(!isset($webmodules[$location])) {
        $location=getSiblingModule($location);
      }
    }
    $logins=$cache->get('logins');
    if(!$logins) $logins=array();
    $loginkey=-1;
    $currtime=time();
    $sid=session_id();
    foreach($logins as $loginid => $logindata) {
      if($logindata['sessionid']==$sid) $loginkey=$loginid;
      if($logindata['lastlogin']+60<$currtime) unset($logins[$loginid]);
    }
    sort($logins);
    $ip=$_SERVER['REMOTE_ADDR'];
    if(isset($_SERVER['HTTP_X_REAL_IP'])) $ip=$_SERVER['HTTP_X_REAL_IP'];
    if($loginkey==-1) $loginkey=count($logins);
    if(isset($permissions['name'])) $logins[$loginkey] = array('sessionid' => $sid, 'login' => $_SESSION['login'], 'ip' => $ip, 'profile' => $permissions['role'], 'profilename' => $permissions['rolename'], 'lastlogin' => $currtime, 'name' => $permissions['name']);
    $cache->set('logins',$logins,0,62);
    if(isset($webmodules[$location])) {
      session_write_close();
      if(checkScope($location)&&$webmodules[$location]->check(isset($_GET['json']))) {
        if(isset($_GET['json'])) {
          $json_result=array();
          $loc=explode('/',$location);
          $locpath='';
          foreach($loc as $locpart) {
            if($locpath!='') $locpath.='/';
            $locpath.=$locpart;
            if(isset($webmodules[$locpath])&&$webmodules[$locpath]->method_exists('json')) $json_result+=$webmodules[$locpath]->json();
          }
          if(isset($json_result['content'])&&iset($json_result['content-type'])) {
            header('Content-Type: ' . $json_result['content-type']);
            if(isset($json_resule['content-name'])) header('Content-Disposition: attachment; filename='.$json_resule['content-name']);
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . strlen($json_resule['content']));
            printf($json_resule['content']);
          } else {
            echo json_encode($json_result);
          }
        } else {
          include dirname(__DIR__).'/web/index.php';
        }
      } else {
        header('HTTP/1.0 403 Forbidden');
        include dirname(__DIR__).'/web/e403.php';
      }
    } else {
      if(isset($_GET['json'])&&($location=='/')) {
        include dirname(__DIR__).'/web/json.php';
      } else {
        header('HTTP/1.0 404 Forbidden');
        include dirname(__DIR__).'/web/e404.php';
      }
    }
    try {
      $ami->disconnect();
    } catch(\Exception $e) {
      ;
    }
  }
}

unset($ami);
if(isset($_SESSION['login'])) {
  startProcessing();
}

if(!isset($ami)) {
  if(isset($_GET['json'])&&($_GET['json']=='login')) {
    if(isset($_GET['login'])) {
      $_SESSION['login'] = $_GET['login'];
      $_SESSION['passwd'] = $_GET['passwd'];
    }
    echo json_encode(array());
  } else if(isset($_GET['json'])&&($_GET['json']=='run')&&isset($_GET['run'])) {
    if(isset($_GET['login'])) {
      $_SESSION['login'] = $_GET['login'];
      $_SESSION['passwd'] = $_GET['passwd'];
      $_GET['json']=$_GET['run'];
      startProcessing();
    }
  } else {
    include dirname(__DIR__).'/web/login.php';
  }
}


?>
