<?php

namespace core\cdr\filter\noop;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'cdr/filter');
    return $result;
  }

  public function check($write = false) {
    return checkLicense('oasterisk-core');
  }

  public function apps() {
    return array('NoOp','');
  }

  public function filter($data) {
    $records=&$data['records'];
    unset($records[$data['record']]);
    return false;
  }

}

?>
