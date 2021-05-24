<?php

namespace scheduler;

/**
 * Класс определяющий коллекцию расписаний 
 */

class Schedules extends \Module implements \module\ICollection {
  
  private $schedules;

  public function __construct() {
    parent::__construct();
    $this->rewind();
  }

  /**
   * Создает новый элемент коллекции
   *
   * @param Schedule $subject Субъект который необходимо добавить в коллекцию. Контроль типов обязателен.
   * @return bool Возвращает истину если удалось добавить субьект в коллекцию.
   */
  public static function add(\module\ISubject &$subject) {
    self::notify(self::ADD, $subject);
    return true;
  }

  /**
   * Создает новый элемент коллекции
   *
   * @param Schedule $subject Субъект который необходимо переименовать. Контроль типов обязателен.
   * @return bool Возвращает истину если удалось добавить переименовать субьект.
   */
  public static function rename(\module\ISubject &$subject) {
    self::notify(self::RENAME, $subject);
    return true;
  }

  /**
   * Создает новый элемент коллекции
   *
   * @param Schedule $subject Субъект который необходимо изменить. Контроль типов обязателен.
   * @return bool Возвращает истину если удалось изменить субьект.
   */
  public static function change(\module\ISubject &$subject) {
    self::notify(self::CHANGE, $subject);
    return true;
  }

  /**
   * Удаляет субьект из коллекции
   *
   * @param Schedule $subject Субьект который необходимо удалить из коллекции.
   * @return bool Возвращает истину если субьект удалось удалить из коллекции.
   */
  public static function remove(\module\ISubject &$subject) {
    self::notify(self::REMOVE, $subject);
    return true;
  }

  public function count() {
    return count($this->schedules);
  }

  /**
   *  Перематывает итератор на первый элемент массива полей
   *
   * @return void 
   */
  public function rewind() {
    $schedjson = '[{"id": ""}]';
    $this->schedules = array();
    $items = \config\DB::readData('schedules', $schedjson);
    foreach($items as $schedule) {
      $this->schedules[] = $schedule->id;
    }
    reset($this->schedules);
  }

  /**
   * Возвращает текущий элемент массива полей
   *
   * @return mixed
   */
  public function current() {
    $schedule = current($this->schedules);
    return new Schedule($schedule);
  }

  /**
   * Возвращает ключ текущего элемента массива полей
   *
   * @return int|string|null Возвращает ключ текущего элемента или же NULL при неудаче. 
   */
  public function key() {
    return current($this->schedules);
  }

  /**
   * Передвигает текущую позицию к следующему элементу массива полей
   *
   * @return void
   */
  public function next() {
    next($this->schedules);
  }

  /**
   * Проверяет корректность текущей позиции массива полей
   *
   * @return bool Возвращает TRUE в случае успешного завершения или FALSE в случае возникновения ошибки
   */
  public function valid() {
    return (key($this->schedules) !== null);
  }

  /**
   * Возвращает перечень ключей идентификаторов 
   *
   * @return string[]
   */
  public function keys() {
    $keys = array();
    $this->rewind();
    while($key = $this->key()) {
      $keys[] = $key;
      $this->next();
    }
    return $keys;
  }

  /**
   * Осуществляет поиск субьекта с указанным идентификатором
   *
   * @param string $id Идентификатор субьекта
   * @return \core\Schedule
   */
  public static function find(string $id) {
    $class = get_called_class();
    $iterator = new $class();
    $result = null;
    $iterator->rewind();
    while($key = $iterator->key()) {
      if($key == $id) {
        $result = $iterator->current();
        break;
      }
      $iterator->next();
    }
    return $result;
  }

}

?>