<?php

namespace core;

class ActionHangupPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/hangup';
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