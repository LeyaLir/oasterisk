<?php

namespace confbridge\security\confgroup;

require_once 'web/seczone.php';

class Module extends \SecZone {

  protected static $zoneclass = 'confbridge_group';
  protected static $zonename = 'Группы участников конференц-комнат';

}

?>