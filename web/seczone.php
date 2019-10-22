<?php

class SecZone extends Module {

  protected static $zoneclass = 'dummy';
  protected static $zonename = 'Dummy';

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'core/seczone');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    return $result;
  }

  public function info() {
    return array("class" => static::$zoneclass, "name" => static::$zonename);
  }

  public function getSeczones() {
    $result = array();
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      $allzone_cnt=getDB('seczone_persist', 'count');
      for($j=1; $j<=$allzone_cnt; $j++) {
        $zone_id=getDB('seczone_persist', 'seczone_'.$j.'/id');
        if($zone_id==$id) {
          $result[$zone_id]=getDB('seczone_persist', 'seczone_'.$j.'/title');
        }
      }
    }
    return $result;
  }

  public function getObjects($seczone) {
    $result = array();
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
          $title = $role_id;
          $result[$role_id]=$title;
        }
      }
    }
    return $result;
  }

  public function hasObject($seczone, $object) {
    $result = false;
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
          if($role_id==$object) {
            $result=true;
            break;
          }
        }
        break;
      }
    }
    return $result;
  }

  public function addObject($seczone, $object) {
    $result = false;
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    if(empty($zone_cnt)) {
      $zone_cnt=0;
    }
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
          if($role_id==$object) {
            $result=true;
            break;
          }
        }
        if($result) {
          $result = ';exists';
          break;
        }
        $role_cnt++;
        setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$role_cnt.'/id',$object);
        setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count', $role_cnt);
        $result=true;
        break;
      }
    }
    if(!$result) {
      setDB('seczone_persist/'.static::$zoneclass, 'zone_'.($zone_cnt+1).'/id', $seczone);
      setDB('seczone_persist/'.static::$zoneclass.'/zone_'.($zone_cnt+1), 'count', 1);
      setDB('seczone_persist/'.static::$zoneclass, 'count', $zone_cnt+1);
      $role_cnt=1;
      setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$role_cnt.'/id',$object);
      setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count', $role_cnt);
      $result=true;
    }
    return $result;
  }

  public function removeObject($seczone, $object) {
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
          if($role_id==$object) {
            if($role_cnt==1) return static::_clearObjects($seczone);
            deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i.'/entry_'.$j);
            for($k=$j+1; $k<=$role_cnt; $k++) {
              setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.($k-1).'/id', getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$k.'/id'));
            }
            deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i.'/entry_'.$role_cnt);
            setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count', $role_cnt-1);
            return true;
          }
        }
      }
    }
    return false;
  }

  public static function _clearObjects($seczone) {
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i);
        for($j=$i+1; $j<=$zone_cnt; $j++) {
          setDB('seczone_persist/'.static::$zoneclass, 'zone_'.($j-1).'/id', getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$j.'/id'));
          $role_cnt=getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$j, 'count');
          for($k=1; $k<=$role_cnt; $k++) {
            setDB('seczone_persist/'.static::$zoneclass.'/zone_'.($j-1), 'entry_'.$k.'/id', getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$j, 'entry_'.$k.'/id'));
          }
          setDB('seczone_persist/'.static::$zoneclass.'/zone_'.($j-1), 'count', $role_cnt);
        }
        deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$zone_cnt);
        setDB('seczone_persist/'.static::$zoneclass, 'count', $zone_cnt-1);
        return true;
      }
    }
    return false;
  }

  public function clearObjects($seczone) {
    return self::_clearObjects($seczone);
  }

  public function renameSeczone($seczone, $newzone) {
    $result = false;
    $zone_cnt=getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        setDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id', $newzone);
        break;
      }
    }
    return $result;
  }

}

?>