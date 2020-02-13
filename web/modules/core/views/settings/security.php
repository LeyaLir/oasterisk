<?php

namespace core;

class SequritySettings extends MenuModule {

  public static function getLocation() {
    return 'settings/security';
  }

  public static function getMenu() {
    return array("Безопасность", 11, "oi oi-key");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('security_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "profiles": {
        $result['profiles']=array_keys(self::$internal_priveleges);
      } break;
      case "roles": {
        $roles=array();
        foreach(self::getRoles() as $role => $title) {
          if(self::checkEffectivePriv('security_role', $role, 'security_reader')) $roles[]=array('id'=>$role, 'title'=>$title);
        }
        $result['roles']=$roles;
      } break;
    }
    return $result;
  }

  public function scripts() {
    ?>
    <script>
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();
    </script>
    <?php
  }

}

?>