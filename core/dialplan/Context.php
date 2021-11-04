<?php

namespace dialplan;

use Iterator;

class Context extends \module\Subject implements Iterator {
  
  /**
   * Ссылка на INI файл настроек
   *
   * @var \INIProcessor $ini
   */
  private $ini = null;
 
  protected $items;

  /**
   * Конструктор с идентификатором - инициализирует модель
   */
  public function __construct(string $id = null) {
    $this->ini = self::getINI('/etc/asterisk/extensions.conf');
    parent::__construct($id);
    if(isset($this->ini->$id)) {
      $this->data->title = $this->ini->$id->getComment();
      if(empty($this->data->title)) $this->data->title = $id;
      foreach($this->ini->$id as $exten => $value) {
        if($value instanceof \config\INIPropertyExten) {
          $actiondata = array();
          $actions = $value->getValue();
          foreach($actions as $prio => $action) {
            $app = Application::find($action);
            if($app) {
              $app->alias = $action->getAlias();
              $app->title = $action->getComment()?$action->getComment():$exten;
              $actiondata[$prio] = $app;
            }
          }
          $this->data->$exten = $actiondata;
        }
      }
      $this->old_id = $id;
    } else {
      $this->data->title = $id;
    }
    $this->rewind();
    $this->id = $id;
  }

  /**
   * Деструктор - освобождает память
   */
  public function __destruct() {
    parent::__destruct();
    unset($this->ini);
  }

  /**
   * Метод осуществляет установку нового значения приватного свойства
   *
   * @param mixed $property Имя свойства
   * @param mixed $value Значение свойства
   */
  public function __set($property, $value){
    if(is_array($value)) {
      $this->data->$property = $value;
      $this->changed = true;
      return true;
    }
    return parent::__set($property, $value);
  }

  /**
   * Сохраняет настройки
   *
   * @return bool Возвращает истину в случае успешного сохранения
   */
  public function save() {
    $sectionname = $this->id;
    if(!$sectionname) return false;
    if(!$this->changed) return false;

    if($this->old_id!==null) {
      if($this->id!=$this->old_id) {
        Dialplan::rename($this);
      } else {
        Dialplan::change($this);
      }
    } else { //Создаем расписание
      Dialplan::add($this);
    }
    return true;
  }

  /**
   * Удаляет субьект коллекции
   *
   * @return bool Возвращает истину в случае успешного удаление субьекта
   */
  public function delete() {
    if(!$this->old_id) return false;
    $sectionname = $this->old_id;
    Dialplan::remove($this);
    return true;
  }

  /**
   * Перезагружает
   *
   * @return bool Возвращает истину в случае успешной перезагрузки
   */
  public function reload(){
    if($this->ami) {
      $this->ami->send_request('Command', array('Command' => 'dialplan reload'));
      return true;
    } else {
      system('asterisk -rx "dialplan reload"');
      return true;
    }
  }

  public function count() {
    return count($this->items);
  }

  /**
   * Возвращает ключ текущего элемента массива полей
   *
   * @return int|string|null Возвращает ключ текущего элемента или же NULL при неудаче. 
   */
  public function key() {
    return current($this->items);
  }

  /**
   * Передвигает текущую позицию к следующему элементу массива полей
   *
   * @return void
   */
  public function next() {
    next($this->items);
  }

  /**
   * Проверяет корректность текущей позиции массива полей
   *
   * @return bool Возвращает TRUE в случае успешного завершения или FALSE в случае возникновения ошибки
   */
  public function valid() {
    return (key($this->items) !== null);
  }

    /**
   * Возвращает перечень ключей идентификаторов 
   *
   * @return string[]
   */
  public function keys() {
    $this->rewind();
    return array_values($this->items);
  }

  /**
   *  Перематывает итератор на первый элемент массива полей
   *
   * @return void 
   */
  public function rewind() {
    $this->items = array();
    foreach($this->data as $exten => $extendata) {
      if($exten=='title') continue;
      $this->items[] = $exten;
    }
    reset($this->items);
  }

  /**
   * Возвращает текущий элемент массива полей
   *
   * @return Application[]
   */
  public function current() {
    $exten = current($this->items);
    if(isset($this->data->$exten)) {
      return $this->data->$exten;
    }
    return null;
  }

}

?>