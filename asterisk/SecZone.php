<?php

namespace core;

class SecZone extends Module {

  protected static $zoneclass = 'dummy';
  protected static $zonename = 'Dummy';

  public static function check($write = false) {
    global $modules;
    $result = true;
    return $result;
  }

  public static function info() {
    return array("class" => static::$zoneclass, "name" => static::$zonename);
  }

  public function getSeczones() {
    $result = array();
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      $allzone_cnt=self::getDB('seczone_persist', 'count');
      for($j=1; $j<=$allzone_cnt; $j++) {
        $zone_id=self::getDB('seczone_persist', 'seczone_'.$j.'/id');
        if($zone_id==$id) {
          $result[$zone_id]=self::getDB('seczone_persist', 'seczone_'.$j.'/title');
        }
      }
    }
    return $result;
  }

  public function getObjects($seczone) {
    $result = array();
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
          $title = $role_id;
          $result[$role_id]=$title;
        }
      }
    }
    return $result;
  }

  public function hasObject($seczone, $object) {
    $result = false;
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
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
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    if(empty($zone_cnt)) {
      $zone_cnt=0;
    }
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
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
        self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$role_cnt.'/id',$object);
        self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count', $role_cnt);
        $result=true;
        break;
      }
    }
    if(!$result) {
      self::setDB('seczone_persist/'.static::$zoneclass, 'zone_'.($zone_cnt+1).'/id', $seczone);
      self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.($zone_cnt+1), 'count', 1);
      self::setDB('seczone_persist/'.static::$zoneclass, 'count', $zone_cnt+1);
      $role_cnt=1;
      self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$role_cnt.'/id',$object);
      self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count', $role_cnt);
      $result=true;
    }
    return $result;
  }

  public function removeObject($seczone, $object) {
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        $role_cnt=self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count');
        for($j=1; $j<=$role_cnt; $j++) {
          $role_id = self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$j.'/id');
          if($role_id==$object) {
            if($role_cnt==1) return self::clearObjects($seczone);
            self::deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i.'/entry_'.$j);
            for($k=$j+1; $k<=$role_cnt; $k++) {
              self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.($k-1).'/id', getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'entry_'.$k.'/id'));
            }
            self::deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i.'/entry_'.$role_cnt);
            self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i, 'count', $role_cnt-1);
            return true;
          }
        }
      }
    }
    return false;
  }

  public function clearObjects($seczone) {
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        self::deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$i);
        for($j=$i+1; $j<=$zone_cnt; $j++) {
          self::setDB('seczone_persist/'.static::$zoneclass, 'zone_'.($j-1).'/id', self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$j.'/id'));
          $role_cnt=self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$j, 'count');
          for($k=1; $k<=$role_cnt; $k++) {
            self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.($j-1), 'entry_'.$k.'/id', self::getDB('seczone_persist/'.static::$zoneclass.'/zone_'.$j, 'entry_'.$k.'/id'));
          }
          self::setDB('seczone_persist/'.static::$zoneclass.'/zone_'.($j-1), 'count', $role_cnt);
        }
        self::deltreeDB('seczone_persist/'.static::$zoneclass.'/zone_'.$zone_cnt);
        self::setDB('seczone_persist/'.static::$zoneclass, 'count', $zone_cnt-1);
        return true;
      }
    }
    return false;
  }

  public function renameSeczone($seczone, $newzone) {
    $result = false;
    $zone_cnt=self::getDB('seczone_persist/'.static::$zoneclass, 'count');
    for($i=1; $i<=$zone_cnt; $i++) {
      $id = self::getDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id');
      if($id==$seczone) {
        self::setDB('seczone_persist/'.static::$zoneclass, 'zone_'.$i.'/id', $newzone);
        break;
      }
    }
    return $result;
  }

}

?>