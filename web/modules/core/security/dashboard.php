<?php

namespace core\security\dashboard;

require_once 'web/seczone.php';

class Module extends \SecZone {

  protected static $zoneclass = 'dashboard_panel';
  protected static $zonename = 'Панель состояния';

}

?>