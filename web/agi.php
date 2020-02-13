#!/usr/bin/php
<?php

set_include_path(get_include_path() . PATH_SEPARATOR . dirname(__DIR__));

array_shift($_SERVER['argv']);
foreach($_SERVER['argv'] as $arg) {
  $pieces = explode('=',$arg);
  if(count($pieces) >= 2) {
    $real_key = $pieces[0];
    array_shift($pieces);
    $real_value = implode('=', $pieces);
    $_GET[$real_key] = $real_value;
  } else {
    $_GET[$pieces[0]] = true;
  }
}

session_start();

if(!isset($_GET['agi'])) {
 exit(201);
}
$location=$_GET['agi'];

require 'asterisk/asterisk.php';
require 'web/modules.php';

$privileges = array();

function startProcessing() {
  global $_AGI;
  global $_CACHE;
  global $webmodules;
  global $location;
  $_AGI = new \AGI();

  $_CACHE = new Memcached;
  $_CACHE->addServer('localhost',0);

  if(isset($_AGI)) {
    updateModules();
    $modules = getModulesByNamespace($location);
    if(count($modules)>0) {
      session_write_close();
      $retcode=0;
      foreach($modules as $module) {
        if(method_exists($module, 'agi')) $retcode|=$module->agi();
      }
      return $retcode;
    } else {
      return 203;
    }
  }
}

unset($_AGI);

$agi_return=200;

if(!isset($_AGI)) {
  $agi_return = startProcessing();
}

exit($agi_return);

?>
