<?php

namespace core;

class IVRCollection extends \module\Collection {
  
  /**
   *  Перематывает итератор на первый элемент массива полей
   *
   * @return void 
   */
  public function rewind() {
    $jsondata = '[{"id": ""}]';
    $this->items = array();
    $items = \config\DB::readData('ivr', $jsondata);
    foreach($items as $ivr) {
      $this->ivr[] = $ivr->id;
    }
    reset($this->ivr);
  }

  /**
   * Возвращает текущий элемент массива полей
   *
   * @return mixed
   */
  public function current() {
    $ivr = current($this->ivr);
    return new \core\IVR($ivr);
  }

}
?>