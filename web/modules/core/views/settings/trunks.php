<?php

namespace core;

class TrunksSettings extends MenuModule {

  public static function getLocation() {
    return 'settings/trunks';
  }

  public static function getMenu() {
    return array("Транковые соединения", 2, "oi oi-globe");
  }

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "get-contexts": {
        $dialplan=getModuleByClass('core\Dialplan');
        $result['contexts']=$dialplan->getContexts();
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    printf('<script>');
    ?>
      var context_data = [];

      $(function () {
         $('[data-toggle="tooltip"]').tooltip();
         $('[data-toggle="popover"]').popover();
 
         $.getJSON('/<?=$location?>',{json: 'get-contexts'}).done(function(contexts) {
          context_data.splice(0);
          context_data.push.apply(context_data,contexts.contexts);
        });
      });
    <?php
    printf('</script>');
  }

}

?>