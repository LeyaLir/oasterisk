<?php

namespace channel;

/**
 * Интерфейс реализующий субьект коллекции
 * Должен содержать набор приватных свойств и геттеры/сеттеры для их обработки
 * Метод save - сохраняет субьект
 * Метод delete вызывает метод delete класса коллекции
 */
abstract class Line extends \module\MorphingSubject {

  /**
   * Приватное свойство со ссылкой на класс реализующий интерфейс коллекции
   *
   * @var \channel\Lines $collection
   */
  private static $collection = 'channels\\LineCollection';

  /**
   * Функция должна возвращать тип канального драйвера для view и rest интерфейсов
   *
   * @return string
   */
  abstract static function getTypeName();

  /**
   * Функция должна возвращать натименование типа канального драйвера для отображения в списках
   *
   * @return string
   */
  abstract static function getTypeTitle();

}
?>