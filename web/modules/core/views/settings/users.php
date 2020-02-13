<?php

namespace core;

class PeersSettings extends MenuModule {

  public static function getLocation() {
    return 'settings/peers';
  }

  public static function getMenu() {
    return array("Абоненты", 3, "oi oi-person");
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