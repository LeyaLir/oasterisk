<?php
 $result = array();

 switch($_GET['json']) {

   case 'logout': {
     session_unset('login');
     session_unset('passwd');
   } break;

 }

 echo json_encode($result);
?>
