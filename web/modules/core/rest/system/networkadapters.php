<?php

namespace core;

class NetworkAdaptersREST extends \module\Rest {

  public static function getServiceLocation() {
    return 'system/networkadaptors';
    //return 'system/hardware/networkadaptors';
  }

  public function json(string $request, \stdClass $request_data) {
    $result = new \stdClass();
  
    switch($request) {
      case "menuItems":{
        //$adapters = new NetworkAdapters();
        $adapters = new EthernetAdapters();
        $objects = array();
        foreach($adapters as $id => $data) {
          $objects[]=(object)array('id' => $id, 'title' => $data->title);
        }
        $result = self::returnResult($objects);
        unset($adapters);
      } break;
      case "get":{
        $adapter = new NetworkAdapter($request_data->id);
        $result = self::returnResult($adapter->cast());
      } break;
      case "set":{
        if($this->checkPriv('settings_writer')) {
          $adapter = new NetworkAdapter();
          $adapter->assign($request_data);
          if($adapter->save()) {
            $result = self::returnSuccess();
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