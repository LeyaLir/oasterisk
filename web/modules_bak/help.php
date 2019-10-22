<?php
namespace help;

class Module {

  function check($write=false) {
    return true;
  }

  function json() {

  }

  function render() {
    echo $GLOBALS['location'];
  }

}
?>
