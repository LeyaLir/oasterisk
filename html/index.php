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
  global $_AMI;
  global $_CACHE;
  global $_MANAGECMDS;
  global $location;
  $_AMI = new \AMI();
  if(!$_AMI->connect('127.0.0.1', $_SESSION['login'], $_SESSION['passwd'])) {
    error_log('not connected');
    unset($_AMI);
    unset($GLOBALS['_AMI']);
  }

  if(isset($_AMI)) {
    $_CACHE = new \Memcached;
    $_CACHE->addServer('localhost',0);
    $_MANAGECMDS = $_AMI->listCommands();
    array_shift($_MANAGECMDS);
    array_shift($_MANAGECMDS);
    $_MANAGECMDS=array_keys($_MANAGECMDS);
    updateModules();
    $module = findModuleByPath($location);
    if(!isset($_GET['json'])) {
      if(!$module) {
        $newlocation = getSiblingPath($location);
        if($newlocation) $location = $newlocation;
        $module = findModuleByPath($location);
      }
    }
    if($module) {
      $moduleclass=$module['class'];
      $module=new $moduleclass();
      session_write_close();
      if($moduleclass::checkScope($location)) {
        if(isset($_GET['json'])) {
          $json_result=array();
          $loc=explode('/',$location);
          $locpath='';
          foreach($loc as $locpart) {
            if($locpath!='') $locpath.='/';
            $locpath.=$locpart;
            $submodule = getModuleByPath($locpath);
            if($submodule&&method_exists($submodule, 'json')) $json_result+=$submodule->json();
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
      $_AMI->disconnect();
    } catch(\Exception $e) {
      ;
    }
  }
}

if(isset($_SESSION['login'])) {
  startProcessing();
}

if(!isset($_AMI)) {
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
