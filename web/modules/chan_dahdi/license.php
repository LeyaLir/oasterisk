<?php

namespace chan_dahdi\license;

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
    $result = array("name" => 'Модуль каналов E1/T1', "codename" => 'oasterisk-e1', "valid" => checkLicense('oasterisk-e1'), "license" => getLicenseInfo('oasterisk-e1'), "agreement" => $agreement);
    return $result;
  }

}
