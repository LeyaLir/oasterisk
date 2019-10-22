<?php

namespace core\security\dialplan;

require_once 'web/seczone.php';

class Module extends \SecZone {

  protected static $zoneclass = 'dialplan_context';
  protected static $zonename = 'Контекст диалплана';

}

?>