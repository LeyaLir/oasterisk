<?php

namespace channel;

/**
 * Интерфейс реализующий коллекцию линий связи
 */
class Lines extends \module\MorphingCollection {

  public function __construct() {
    parent::__construct();
  }

  /**
   * Осуществляет поиск субьекта с указанным идентификатором
   *
   * @param string $id Идентификатор субьекта
   * @return Line
   */
  public static function find(string $id) {
    list($linetype, $lineid) = explode('/', $id, 2);
    if(empty($lineid)) return null;
    $class = get_called_class();
    $iterator = new $class();
    $result = null;
    $iterator->rewind();
    while($key = $iterator->key()) {
      $collectionclass = $iterator->getCurrentClass();
      if(($collectionclass::type == $linetype) && ($key == $lineid)) {
        $result = $iterator->current();
        break;
      }
      $iterator->next();
    }
    return $result;
  }

}
?>