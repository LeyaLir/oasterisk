<?php

namespace core;

class ActionSchedulerPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/scheduler';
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