<?php

namespace core\cdr\filter\dial;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'cdr/filter');
    return $result;
  }

  public function check($write = false) {
    return checkLicense('oasterisk-core');
  }

}

?>
