<?php

namespace core;

class DateTimeModel extends \Module implements \module\IModel {

  /**
   * Конструктор без аргументов - инициализирует модель
   */
  public function __construct(){
    // error_log(time());
    // exec('ls /usr/share/zoneinfo/', $info);
    // foreach ($info as $k => $v) {
    //   error_log($k.'  '.$v);
    // }

  }

  /**
   * Деструктор - освобождает память
   */
  public function __destruct() {
  }

  public static function getTimezonelist() {
    static $data = null;
    exec('timedatectl list-timezones', $info);
    foreach($info as $line) {
      $pos = stripos($line, '/');
      if($pos!==false) {
        $data[trim(substr($line, 0, $pos))][] = trim(substr($line, $pos+1));
      } else {
        $data[$line] = null;
      }
    }
    return $data;
  }

  /**
   * Метод осуществляет проверку существования приватного свойства и возвращает его значение
   *
   * @param mixed $property Имя свойства
   * @return mixed Значение свойства
   */
  public function __get($property){
    if ($property == 'timezone') return exec('cat /etc/timezone');
    if ($property == 'unixtimestamp') return exec('sudo hwclock');
    if ($property == 'mode') {
      exec('timedatectl',$info);
      $pattern = 'Network time on:';
      foreach($info as $line) {
        $pos = stripos($line, $pattern);
        if($pos!==false) {
          return trim(substr($line, $pos + strlen($pattern)));
        }
      }
    }
    if ($property == 'ntpserver') return null;
    return null;
  }

  /**
   * Метод осуществляет установку нового значения приватного свойства
   *
   * @param mixed $property Имя свойства
   * @param mixed $value Значение свойства
   */
  public function __set($property, $value){
    if ($property == 'timezone') exec('sudo timedatectl set-timezone '.$value);
    if ($property == 'unixtimestamp') exec('date -s '.$value);
    //if ($property == 'unixtimestamp') exec('sudo hwclock --set --date='.$value);
    if ($property == 'mode') exec('sudo timedatectl set-ntp '.$value); 
   // if ($property == 'ntpserver') ;
    //return null; 
  }

  /**
   * Сохраняет настройки
   *
   * @return bool Возвращает истину в случае успешного сохранения
   */
  public function save(){
    return null;
  }

  /**
   * Перезагружает
   *
   * @return bool Возвращает истину в случае успешной перезагрузки
   */
  public function reload(){
    //return $this->ami->send_request('Command', array('Command' => 'core reload'))!==false;
  }

  /**
    * Возвращает все свойства в виде объекта со свойствами
    *
    * @return \stdClass
    */
  public function cast() {
    $keys = array();
    $keys['timezone'] = $this->__get('timezone');
    $keys['unixtimestamp'] = $this->__get('unixtimestamp');
    $keys['mode'] = $this->__get('mode');
    $keys['ntpserver'] = $this->__get('ntpserver');
    $keys['test'] = self::getTimezonelist();
    return (object) $keys;
    
  }
  
  /**
    * Устанавливает все свойства новыми значениями
    *
    * @param stdClass $assign_data Объект со свойствами - ключ→значение 
    */
  public function assign($assign_data){
    foreach($assign_data as $key => $defvalue) {
      if(isset($this->$key)) $this->__set($key, $assign_data->$key);
    }
  }
}
?>