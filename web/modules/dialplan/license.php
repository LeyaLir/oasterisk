<?php

namespace dialplan\license;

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
    $result = array("name" => 'Модуль управления логикой работы', "codename" => 'oasterisk-dialplan', "valid" => checkLicense('oasterisk-dialplan'), "license" => getLicenseInfo('oasterisk-dialplan'), "agreement" => $agreement);
    return $result;
  }

}