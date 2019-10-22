<?php

namespace core\seczone;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/seczones');
    return $result;
  }

  public function check($write = false) {
    return true;
  }

  public static function _getSeczones() {
    $result = array();
    $zone_cnt=getDB('seczone_persist', 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $result[getDB('seczone_persist', 'zone_'.$i.'/id')]=getDB('seczone_persist', 'zone_'.$i.'/title');
    }
    return $result;
  }

  public function getSeczones() {
    return self::_getSeczones();
  }

  public static function _getSeczone($seczone) {
    $result = null;
    if($seczone===null) return $result;
    $zone_cnt=getDB('seczone_persist', 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $zone_id=getDB('seczone_persist', 'zone_'.$i.'/id');
      if($zone_id==$seczone) {
        $result['id']=$zone_id;
        $result['title']=getDB('seczone_persist', 'zone_'.$i.'/title');
        $result['privs']=array();
        $privs_count=getDB('seczone_persist', 'zone_'.$i.'/privs/count');
        for($j=1;$j<=$privs_count; $j++) {
          $result['privs'][]=getDB('seczone_persist', 'zone_'.$i.'/privs/priv_'.$j);
        }
        break;
      }
    }
    return $result;
  }

  public function getSeczone($seczone) {
    return self::_getSeczone($seczone);
  }

  public function setSeczone($seczone, $newid, $title, $privs) {
    $result = false;
    if(!empty($seczone)&&($seczone!=$newid)) { //rename
      $seczone_cnt=getDB('seczone_persist', 'count');
      for($i=1; $i<=$seczone_cnt; $i++) {
        $seczone_id=getDB('seczone_persist', 'zone_'.$i.'/id');
        if($seczone_id==$newid) {
          return ';exists';
        }
      }
      for($i=1; $i<=$seczone_cnt; $i++) {
        $seczone_id=getDB('seczone_persist', 'zone_'.$i.'/id');
        if($seczone_id==$seczone) {
          setDB('seczone_persist', 'zone_'.$i.'/id', $newid);
          break;
        }
      }
      $result=self::_renameSeczoneObjects($seczone, $newid);
    }
    if((!isset($seczone))||$seczone=='') { //new
      $seczone_cnt=getDB('seczone_persist', 'count');
      for($i=1; $i<=$seczone_cnt; $i++) {
        $seczone_id=getDB('seczone_persist', 'zone_'.$i.'/id');
        if($seczone_id==$newid) {
          return ';exists';
        }
      }
      $seczone_cnt++;
      setDB('seczone_persist', 'zone_'.$seczone_cnt.'/id',$newid);
      setDB('seczone_persist', 'count', $seczone_cnt);
    }
    $seczone_cnt=getDB('seczone_persist', 'count');
    for($i=1; $i<=$seczone_cnt; $i++) {
      $seczone_id=getDB('seczone_persist', 'zone_'.$i.'/id');
      if($seczone_id==$newid) {
        setDB('seczone_persist', 'zone_'.$i.'/title', $title);
        deltreeDB('seczone_persist/seczone_'.$i.'/privs');
        setDB('seczone_persist', 'zone_'.$i.'/privs/count', count($privs));
        foreach($privs as $k => $priv) {
          setDB('seczone_persist', 'zone_'.$i.'/privs/priv_'.($k+1), $priv);
        }
        $result=$newid;
      }
    }
    return $result;
  }

  public function removeSeczone($seczone) {
    $seczone_cnt=getDB('seczone_persist', 'count');
    for($i=1; $i<=$seczone_cnt; $i++) {
      $seczone_id=getDB('seczone_persist', 'zone_'.$i.'/id');
      if($seczone_id==$seczone) {
        deltreeDB('seczone_persist/seczone_'.$i);
        for($j=$i+1; $j<=$seczone_cnt; $j++) {
          setDB('seczone_persist', 'zone_'.($j-1).'/id', getDB('seczone_persist', 'zone_'.$j.'/id'));
          setDB('seczone_persist', 'zone_'.($j-1).'/title', getDB('seczone_persist', 'zone_'.$j.'/title'));
          $privs_count=getDB('seczone_persist', 'zone_'.$j.'/privs/count');
          setDB('seczone_persist', 'zone_'.($j-1).'/privs/count', $privs_count);
          for($k=1; $k<=$privs_count; $k++) {
            setDB('seczone_persist', 'zone_'.($j-1).'/privs/priv_'.$k, getDB('seczone_persist', 'zone_'.$j.'/privs/priv_'.$k));
          }
        }
        deltreeDB('seczone_persist/seczone_'.$seczone_cnt);
        setDB('seczone_persist', 'count', $seczone_cnt-1);
        return self::_clearSeczoneObjects($seczone, null);
      }
    }
    return false;
  }

  public function getSeczoneClasses() {
    $result = array();
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $result[]=$module->info();
      }
    }
    return $result;
  }

  public function getSeczonesByClass($class) {
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          return $module->getSeczones();
        }
      }
    }
    return false;
  }

  public function getSeczoneObjects($seczone, $class) {
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          return $module->getObjects($seczone);
        }
      }
    }
    return false;
  }

  public function hasSeczoneObject($seczone, $class, $object) {
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          return $module->hasObject($seczone, $object);
        }
      }
    }
    return false;
  }

  public static function _getObjectCurrentSeczones($class, $object) {
    global $permissions;
    if(isset($permissions['zones'])) {
      $zones = $permissions['zones'];
    } else {
      $zones = self::_getCurrentSeczones();
    }
    $result = array();
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          foreach($zones as $zone) {
            if($module->hasObject($zone, $object)) {
              $result[]=$zone;
            }
          }
        }
      }
    }
    return $result;
  }

  public static function _getObjectSeczones($class, $object) {
    global $permissions;
    $zones = self::_getSeczones();
    $result = array();
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          foreach($zones as $zone => $title) {
            if($module->hasObject($zone, $object)) {
              $result[]=$zone;
            }
          }
        }
      }
    }
    return $result;
  }

  public function getObjectCurrentSeczones($class, $object) {
    return self::_getObjectCurrentSeczones($class, $object);
  }

  public function getObjectSeczones($class, $object) {
    return self::_getObjectSeczones($class, $object);
  }

  public function addSeczoneObject($seczone, $class, $object) {
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          return $module->addObject($seczone, $object);
        }
      }
    }
    return false;
  }

  public function removeSeczoneObject($seczone, $class, $object) {
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if($info['class']==$class) {
          return $module->removeObject($seczone, $object);
        }
      }
    }
    return false;
  }

  public static function _clearSeczoneObjects($seczone, $class) {
    $result = true;
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        if(($class===null)||($info['class']==$class)) {
          $result&=$module->clearObjects($seczone);
        }
      }
    }
    return $result;
  }

  public static function _renameSeczoneObjects($seczone, $newzone) {
    $result = true;
    $zonemodules=getModulesByNameSpace('core/seczone');
    foreach($zonemodules as $module) {
      if($module->method_exists('info')) {
        $info=$module->info();
        $result&=$module->renameSeczone($seczone, $newzone);
      }
    }
    return $result;
  }

  public function clearSeczoneObjects($seczone, $class) {
    return self::_clearSeczoneObjects($seczone, $class);
  }

  public function renameSeczoneObjects($seczone, $newzone) {
    return self::_renameSeczoneObjects($seczone, $newzone);
  }

  public static function _getCurrentSeczones() {
    global $permissions;
    $result = array();
    if(count($permissions['zones'])==0) $result=self::_getObjectSeczones('security_role',$permissions['role']);
      else $result=$permissions['zones'];
    $permissions['zones']=$result;
    return $result;
  }

  public function getCurrentSeczones() {
    return self::_getCurrentSeczones();
  }

  public function getCurrentPrivs() {
    global $permissions;
    $result = array();
    $zones = self::_getCurrentSeczones();
    if(count($zones)==0) {
      $result=array_fill_keys($permissions['privs'], false);
    } else {
      foreach($zones as $zone) {
        $zoneinfo=self::_getSeczone($zone);
        if(count($zoneinfo['privs'])==0) $zoneinfo['privs']=$permissions['privs'];
        $result=array_merge(array_fill_keys($zoneinfo['privs'], $zone),$result);
      }
    }
    return $result;
  }

  public function getEffectivePrivs($class, $object) {
    global $permissions;
    $result = array();
    $zones = self::_getObjectCurrentSeczones($class, $object);
    if(count($zones)==0) {
      $userzones=self::_getCurrentSeczones();
      if(count($userzones)>0) {
        $result=array_fill_keys($permissions['privs'], false);
      } else {
        $result=array_fill_keys($permissions['privs'], true);
      }
    } else {
      foreach($zones as $zone) {
        $zoneinfo=self::_getSeczone($zone);
        if(count($zoneinfo['privs'])==0) $zoneinfo['privs']=$permissions['privs'];
        $result=array_merge(array_fill_keys($zoneinfo['privs'], $zone),$result);
      }
    }
    return $result;
  }
}

?>