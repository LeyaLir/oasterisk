<?php

namespace core\views\dashboard;


class Module {

  private static $dashboardmodules = null;

  protected static function init() {
    if(self::$dashboardmodules==null)
       self::$dashboardmodules=getModulesByNameSpace('manage/dashboard');
  }

  public function register() {
    $result = array("path" => 'manage/dashboard', "menu" => array("Состояние", 0, "oi oi-pulse"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    if($write) return true;
    $result = checkPriv('system_info');
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
//    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function info() {
    $result = array("zoneclass" => 'dashboard_panel');
    return $result;
  }

  public function getObjects() {
    self::init();
    $result=array();
    foreach(self::$dashboardmodules as $module) {
      $menu=$module->getMenu();
      $id=basename($module->getFilepath());
      $result[]=array('id' => $id, 'text' => $menu);
    }
    return $result;
  }

  public static function ami_event($ecode,$data) {
    $result = array();
    $result['event'] = $ecode;
    $result['data'] = $data;
    echo 'data: ' . json_encode($data) . "\n\n";
    ob_flush();
    flush();
  }

  public function json() {
    self::init();
    global $ami;
    global $permissions;
    $result = array();
    switch($_GET['json']) {
      case "manage": {
        foreach(self::$dashboardmodules as $module) {
          if(checkEffectivePriv('dashboard_panel', basename($module->getFilepath()), 'system_info')) $result=array_merge($result,$module->json());
        }
      } break;
      case "events": {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        @ini_set('output_buffering','Off');
        @ini_set('zlib.output_compression',0);
        ob_end_flush();
        ob_start();
        $lastevent=time();
        while(true) {
          try {
            $res=$ami->wait_response();
            if(isset($res['Event'])&&(in_array($res['Event'],$_GET['events']))) self::ami_event($res['Event'], $res);
            $currentevent=time();
            if(($currentevent-$lastevent)>30) {
              $lastevent=$currentevent;
              self::ami_event('KeepAlive', array('Event' => 'KeepAlive', 'Privilege' => 'system,all'));
            }
          } finally {
          };
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    self::init();
    printf("<script>
function updateStatus() {
  $.getJSON('/$location',{json: 'manage'}).done(function(data) {
");
    foreach(self::$dashboardmodules as $module) {
      if(checkEffectivePriv('dashboard_panel', basename($module->getFilepath()), 'system_info')) $module->scripts();
    }
    printf("
  });
}

$(document).ready(function() {
  updateStatus();
  setInterval('updateStatus()', 5000);
});

</script>");
  }

  public function render() {
    self::init();
    printf("<div class='card-deck'>\n");
    foreach(self::$dashboardmodules as $module) {
      if(checkEffectivePriv('dashboard_panel', basename($module->getFilepath()), 'system_info')) $module->render();
    }
    printf("</div>\n");
  }

}

?>