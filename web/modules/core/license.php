<?php

namespace core\license;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'license');
    return $result;
  }

  public function check($write = false) {
    return true;
  }

  public function info() {
    $agreement = file_get_contents(dirname(__FILE__).'/agreement.html');
    $result = array("name" => 'Базовое программное обеспечение', "codename" => 'oasterisk-core', "valid" => checkLicense('oasterisk-core'), "license" => getLicenseInfo('oasterisk-core'), "agreement" => $agreement);
    return $result;
  }

}