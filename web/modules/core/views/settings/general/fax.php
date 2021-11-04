<?php

namespace core;

class FaxSettings extends \view\View {

  public static function getLocation() {
    return 'settings/general/fax';
  }

  public static function getAPI() {
    return 'general/fax';
  }

  public static function getViewLocation() {
    return 'general/fax';
  }

  public static function getMenu() {
    return (object) array('name' => 'Настройки факса', 'prio' => 5, 'icon' => 'oi oi-print', 'mode' => 'expert');
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {

        this.fax = new widgets.section(parent,'fax',_("Основные параметры"));
        this.maxrate = new widgets.select(this.fax, {id: 'maxrate', value: [{id: 2400, title: 2400}, {id: 4800, title: 4800}, {id: 7200, title: 7200}, {id: 9600, title: 9600}, {id: 12000, title: 12000}, {id: 14400, title: 14400}],search: false}, "Максимальная скорость передачи");
        this.minrate = new widgets.select(this.fax, {id: 'minrate', value: [{id: 2400, title: 2400}, {id: 4800, title: 4800}, {id: 7200, title: 7200}, {id: 9600, title: 9600}, {id: 12000, title: 12000}, {id: 14400, title: 14400}],search: false}, "Минимальная скорость передачи");
        this.statusevents = new widgets.checkbox(this.fax, {single: true, id: 'statusevents', value: false}, "Отправлять события в AMI-интерфейс о ходе передачи факса");
        this.modems = new widgets.list(this.fax, {id: 'modems', options: [{id: 'v17', title: 'v17'}, {id: 'v27', title: 'v27'}, {id: 'v29', title: 'v29'}], clean: true, checkbox: true, sorted: true}, "Тип используемого модема"); 
        // this.modems = new widgets.list(this.fax, {id: 'modems', value: ['v17', 'v27', 'v29'], clean: true, checkbox: true, sorted: true}, "Тип используемого модема"); 
        this.ecm = new widgets.checkbox(this.fax, {single: true, id: 'ecm', value: false}, "Включить корректор ошибок");
        this.t38timeout = new widgets.input(this.fax, {id: 't38timeout',pattern: '[0-9]+'}, "Таймаут согласования передачи по протоколу t38 в миллисекундах");
        
        this.udptl = new widgets.section(parent,'udptl');

        this.subcard1 = new widgets.section(this.udptl,null,_("Диапазон UDPTL адресов"));
        this.udptlstart = new widgets.input(this.subcard1, {id: 'udptlstart', pattern: '[0-9]+'}, "От");
        this.udptlend = new widgets.input(this.subcard1, {id: 'udptlend', pattern: '[0-9]+'}, "До");
        
        this.subcard2 = new widgets.section(this.udptl,null,_("Настройки UDPTL")); 
        this.udptlchecksums = new widgets.checkbox(this.subcard2, {single: true, id: 'udptlchecksums', value: false}, "Включить проверку контрольной суммы UDP");
        this.udptlfecentries = new widgets.input(this.subcard2, {id: 'udptlfecentries', pattern: '[0-9]+'}, "Количество записей коррекции ошибок в одном пакете");
        this.udptlfecspan = new widgets.input(this.subcard2, {id: 'udptlfecspan', pattern: '[0-9]+'}, "Частота для передачи контрольной суммы пакета");
        this.useevenports = new widgets.checkbox(this.subcard2, {single: true, id: 'use_even_ports', value: false}, "Использовать только четные номера потров udp для передачи факса");

      }

      </script>
    <?php
  }
}

?>