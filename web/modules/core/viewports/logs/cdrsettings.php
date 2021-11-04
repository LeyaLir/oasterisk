<?php

namespace core;

class CDRSettingsViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'cdr/settings';
  }

  public static function getAPI(){
    return 'logs/cdr';
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    return $result;
  }

  public function implementation() {
    ?>
      <script>
      async function init(parent, data) {
        this.enable = new widgets.checkbox(parent, {single: true, id: 'enable', value: false}, "Включить журналирование деталей вызовов");
        this.unanswered = new widgets.checkbox(parent, {single: true, id: 'unanswered', value: false}, "Журналировать неотвеченные вызовы");
        this.congestion = new widgets.checkbox(parent, {single: true, id: 'congestion', value: false}, "Журналировать вызовы отвергнутые из-за перегрузки каналов", "Setting this to yes will report each call that fails to complete due to congestion conditions");
        this.endbeforehexten = new widgets.checkbox(parent, {single: true, id: 'endbeforehexten', value: false}, "Закрывать вывод деталей вызовов до запуска расширения h в диалплане", "Обычно запись деталей вызовов не прекращается пока диалплан полностью не завершит работу");
        this.initiatedseconds = new widgets.checkbox(parent, {single: true, id: 'initiatedseconds', value: false}, "При вычислении поля 'billsec' использовать точные значения (до микросекунд)", "По-умолчанию, округляется вверх. Это помогает гарантировать поведение CDR Asterisk аналогичному поведению телекоммуникационных компаний");
        this.batch = new widgets.checkbox(parent, {single: true, id: 'batch', value: false}, "Сохранять детали вызовов в очередь и журналировать пакетами", "Снижает нагрузку на ядро технологической платформы. Внимание: может привести к потере данных при небезопасном завершении работы");
        this.size = new widgets.input(parent, {id: 'size'}, "Максимальное число записей в одном пакете"); 
        this.time = new widgets.input(parent, {id: 'time'}, "Максимальное количество секунд между пакетами", "Пакет записей будет журналирован по завершению этого периода времени, даже если размер не был достигнут"); 
        this.scheduleronly = new widgets.checkbox(parent, {single: true, id: 'scheduleronly', value: false}, "Загружать пакеты в едином потоке планировщика");
        this.safeshutdown = new widgets.checkbox(parent, {single: true, id: 'safeshutdown', value: false}, "Блокировать выключение, пока данные не сохранены");
        this.activeengines = new widgets.list(parent, {id: 'activeengines', options: await this.asyncRequest('get-modules', {id: 'settings'}, 'rest/logs/cdr'), checkbox: true, sorted: true}, "Движки");
      }

      
    </script>
    <?php
  }

}

?>
