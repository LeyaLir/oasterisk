<?php

namespace ext_planfix\license;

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
    $result = array("name" => 'Модуль интеграции с ПланФикс™', "codename" => 'oasterisk-planfix', "valid" => checkLicense('oasterisk-planfix'), "license" => getLicenseInfo('oasterisk-planfix'), "agreement" => $agreement);
    return $result;
  }

}