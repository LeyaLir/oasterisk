<?php

namespace module;

/**
 * Интерфейс реализующий коллекцию субьектов
 */
class MorphingCollection extends \Module implements \module\ICollection {

  /**
   * Список экземпляров объектов дочерних коллекций
   *
   * @var MorphingCollection $_subcollections[]
   */
  private $_subcollections = null;

  /**
   * Текущий выбранный подкласс мутирующей коллекции
   *
   * @var MorphingCollection $_currentclass
   */
  private $_currentclass = null;

  static $type = null;

  /**
   * Конструктор без аргументов - инициализирует коллекцию объектов
   */
  public function __construct() {
    $this->_subcollections = getModulesByClass(get_called_class());
    if(!$this->_subcollections) {
      $this->_subcollections = array();
      self::log('WARNING', 'Abstract collection class detected: '.get_called_class());
    }
  }

  /**
   * Возвращает текущий подкласс коллекции
   *
   * @return MorphingCollection
   */
  function getCurrentClass() {
    return $this->_currentclass;
  }

  /**
   * Создает новый элемент коллекции
   *
   * @param MorphingSubject $subject Субъект который необходимо добавить в коллекцию. Контроль типов обязателен.
   * @return bool Возвращает истину если удалось добавить субьект в коллекцию.
   */
  public static function add(\module\ISubject &$subject) {
    self::notify(self::ADD, $subject);
  }

  /**
   * Переименовывает субьект коллекции
   *
   * @param MorphingSubject $subject Субьект который необходимо удалить из коллекции.
   * @return bool Возвращает истину если субьект удалось удалить из коллекции.
   */
  public static function rename(\module\ISubject &$subject) {
    self::notify(self::RENAME, $subject);
  }

  /**
   * Изменяет субьект из коллекции
   *
   * @param \MorphingSubject $subject Субьект который необходимо удалить из коллекции.
   * @return bool Возвращает истину если субьект удалось удалить из коллекции.
   */
  public static function change(\module\ISubject &$subject) {
    self::notify(self::CHANGE, $subject);
  }

  /**
   * Удаляет субьект из коллекции
   *
   * @param \MorphingSubject $subject Субьект который необходимо удалить из коллекции.
   * @return bool Возвращает истину если субьект удалось удалить из коллекции.
   */
  public static function remove(\module\ISubject &$subject) {
    self::notify(self::REMOVE, $subject);
  }

  /**
   * Метод возвращает количество элементов коллекции
   *
   * @return integer Возвращает количество элементов коллекции
   */
  public function count() {
    $count = 0;
    foreach($this->_subcollections as $subcollection) {
      $count += $subcollection->count();
    }
    return $count;
  }

  /**
   *  Перематывает итератор на первый элемент массива полей
   *
   * @return void 
   */
  public function rewind() {
    foreach($this->_subcollections as $subcollection) $subcollection->rewind();
    reset($this->_subcollections);
    $this->_currentclass = current($this->_subcollections);
  }

  /**
   * Возвращает текущий элемент массива полей
   *
   * @return mixed
   */
  public function current() {
    $subcollection = current($this->_subcollections);
    if($subcollection) return $subcollection->current();
    return null;
  }

  /**
   * Возвращает ключ текущего элемента массива полей
   *
   * @return int|string|null Возвращает ключ текущего элемента или же NULL при неудаче. 
   */
  public function key() {
    $subcollection = current($this->_subcollections);
    if($subcollection) return $subcollection->key();
    return null;
  }

  /**
   * Передвигает текущую позицию к следующему элементу массива полей
   *
   * @return void
   */
  public function next() {
    $subcollection = current($this->_subcollections);
    if($subcollection) {
      $this->_currentclass = $subcollection;
      $next = $subcollection->next();
      if($next) return $next;
      $subcollection = next($this->_subcollections);
      if($subcollection) return $subcollection->current();
    } else {
      $this->_currentclass = null;
    }
    return null;
  }

  /**
   * Проверяет корректность текущей позиции массива полей
   *
   * @return bool Возвращает TRUE в случае успешного завершения или FALSE в случае возникновения ошибки
   */
  public function valid() {
    $subcollection = current($this->_subcollections);
    if($subcollection) {
      return $subcollection->valid();
    }
    return null;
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
   * @return MorphingSubject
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