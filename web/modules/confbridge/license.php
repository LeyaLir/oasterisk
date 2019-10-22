<?php

namespace confbridge\license;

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
    $result = array("name" => 'Модуль конференц-связи', "codename" => 'oasterisk-confbridge', "valid" => checkLicense('oasterisk-confbridge'), "license" => getLicenseInfo('oasterisk-confbridge'), "agreement" => $agreement);
    return $result;
  }

}