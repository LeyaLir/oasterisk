<?php

namespace staff;

/**
 * Ккасс реализующий коллекцию адресных книг
 */
class Groups extends \module\Collection {

  private $dialplan = null;
  
  /**
   * Конструктор без аргументов - инициализирует коллекцию объектов
   */
  public function __construct() {
    $this->dialplan = new \dialplan\Dialplan();
    parent::__construct();
  }

  /**
   *  Перематывает итератор на первый элемент массива полей
   *
   * @return void 
   */
  public function rewind() {
    $contexts = $this->dialplan->keys();
    $this->items = array();
    foreach($contexts as $context) {
      if(strpos($context, 'staff-')===0) {
        $this->items[] = substr($context, 6);
      }
    }
    reset($this->items);
  }

  /**
   * Возвращает текущий элемент массива полей
   *
   * @return mixed
   */
  public function current() {
    $staffgrouplist = current($this->items);
    return new \staff\Group($staffgrouplist);
  }

}
?>