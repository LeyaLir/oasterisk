<?php

namespace core\views\settings\drivers;

class Module {

  private static $drivermodules = null;

  public function register() {
    $result = array("path" => 'settings/drivers', "menu" => array("Канальные драйверы", 1, "oi oi-cog"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "get-contexts": {
        $dialplan=getModuleByNameSpace('core/dialplan');
        $result['contexts']=array();
        foreach($dialplan->getContexts() as $v) {
          $result['contexts'][] = array('id' => $v['id'], 'text' => $v['title']);
        }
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