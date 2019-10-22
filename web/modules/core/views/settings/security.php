<?php

namespace core\views\settings\security;

class Module {

  public function register() {
    $result = array("path" => 'settings/security', "menu" => array("Безопасность", 11, "oi oi-key"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= in_array('security_reader', $permissions['privs']);
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "profiles": {
        global $internal_priveleges;
        $result['profiles']=array_keys($internal_priveleges);
      } break;
      case "roles": {
        $roles=array();
        foreach(getRoles() as $role => $title) {
          if(checkEffectivePriv('security_role', $role, 'security_reader')) $roles[]=array('id'=>$role, 'title'=>$title);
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