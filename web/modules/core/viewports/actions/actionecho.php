<?php

namespace core;

class ActionEchoViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/echo';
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