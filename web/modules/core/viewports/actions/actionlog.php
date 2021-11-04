<?php

namespace core;

class ActionLogPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/log';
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