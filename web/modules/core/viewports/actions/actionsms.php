<?php

namespace core;

class ActionSmsPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/sms';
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