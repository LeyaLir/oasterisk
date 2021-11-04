<?php

namespace core;

class ActionAnswerViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/answer';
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