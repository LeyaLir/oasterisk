<?php

namespace core;

class CoreREST extends \module\Rest {

  public static function getServiceLocation() {
    return 'core';
  }

  public function json(string $request, \stdClass $request_data) {
    $result = new \stdClass();
  
    switch($request) {
      case "setviewmode":{
        if(self::$user->setViewMode($request_data->mode)) {
          $result = self::returnSuccess();
        } else {
          $result = self::returnError('danger', 'Невозможно сохранить режим работы интерфейса');
        }
      } break;
    }
    return $result;
  }
    
}

?>