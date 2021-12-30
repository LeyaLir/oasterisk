<?php
 $result = new \stdClass();

 switch($_GET['json']) {

    case 'logout': {
      unset($_SESSION['login']);
      unset($_SESSION['passwd']);
      unset($_SESSION['permissions']);
      session_unset('login');
      session_unset('passwd');
      session_unset('permissions');
    } break;

    case 'colorcss': {
      $result = null;
      header('Content-Type: text/css');
      $colors = \core\AppearenceSettings::getCurrentSettings(); 
      require_once($_SERVER['DOCUMENT_ROOT'].'/css/bootstrap-varcolors.css');
    } break;

 }

 if($result) echo json_encode($result);
?>
