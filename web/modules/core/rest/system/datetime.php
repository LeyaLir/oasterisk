<?php

namespace core;

class DateTimeREST extends \module\Rest {

  public static function getServiceLocation() {
    return 'system/datetime';
  }

  public function json(string $request, \stdClass $request_data) {
    $result = new \stdClass();
  
    switch($request) {
      case "get":{
        $datetime = new DateTimeModel();
        $result = self::returnResult($datetime->cast());
      } break;
      case "set":{
        if($this->checkPriv('settings_writer')) {
          $datetime = new DateTimeModel();
          $datetime->assign($request_data);
          if($datetime->save()) {
            $result = self::returnSuccess();
            $datetime->reload();
          } else {
            $result = self::returnError('danger', 'Невозможно сохранить настройки');
          }
        } else {
          $result = self::returnError('danger', 'Отказано в доступе');
        }
      } break;
    }
    return $result;
  }
    
}

?>