<?php

namespace core;

class ActionSetPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/set';
  }

  public static function getAPI(){
    return 'ivr/action';
  }

  public function implementation() {
    ?>
      <script>
      
      async function init(parent, data) {

      }


    <?php
  }
}

?>