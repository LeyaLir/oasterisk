<?php

namespace core;

class AsteriskCoreSettings extends \view\View {

  public static function getLocation() {
    return 'settings/general/core';
  }

  public static function getAPI() {
    return 'general/core';
  }

  public static function getViewLocation() {
    return 'general/core';
  }

  public static function getMenu() {
    return (object) array('name' => 'Параметры ядра', 'prio' => 1, 'icon' => 'oi oi-target', 'mode' => 'expert');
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
        this.subcard1 = new widgets.section(parent,null,_("Параметры запуска"));

        this.verbose = new widgets.input(this.subcard1, {id: 'verbose', pattern: /[0-9]+/}, "Уровень детализации консоли");
        this.debug = new widgets.input(this.subcard1, {id: 'debug', pattern: /[0-9]/}, "Уровень отладки");
        this.alwaysfork = new widgets.checkbox(this.subcard1, {single: true, id: 'alwaysfork', value: false}, "Всегда отключаться от консоли", "Несовместимость с использованием текстовой консоли управления");
        this.nofork = new widgets.checkbox(this.subcard1, {single: true, id: 'nofork', value: false}, "Всегда работать в рамках родительского процесса");
        this.runuser = new widgets.select(this.subcard1, {id: 'runuser', value: await this.asyncRequest('user-get'), clean: true, search: false}, "Учетная запись", "Пользователь, под учетной записью которого выполняется ядро технологической платформы");
        this.rungroup = new widgets.select(this.subcard1, {id: 'rungroup', value: await this.asyncRequest('group-get'), clean: true, search: false}, "Группа безопасности", "Группа, под учетной записью которой выполняется ядро технологической платформы");
        this.quiet = new widgets.checkbox(this.subcard1, {single: true, id: 'quiet', value: false}, "Не выводить диагностическую информацию при запуске");
        this.timestamp = new widgets.checkbox(this.subcard1, {single: true, id: 'timestamp', value: false}, "Указывать метку времени для каждого события в консоли");
        this.execincludes = new widgets.checkbox(this.subcard1, {single: true, id: 'execincludes', value: false}, "Разрешить <em class='text-info'>#exec</em> записи в файлах конфигурации");
        this.console = new widgets.checkbox(this.subcard1, {single: true, id: 'console', value: false}, "Всегда запускать в консольном режиме");
        this.highpriority = new widgets.checkbox(this.subcard1, {single: true, id: 'highpriority', value: false}, "Запускать c наивысшим приоритетом в режиме реального времени");
        this.initcrypto = new widgets.checkbox(this.subcard1, {single: true, id: 'initcrypto', value: false}, "Инициализировать шифрование при запуске");
        this.systemname = new widgets.input(this.subcard1, {id: 'systemname', pattern: /[0-9_A-z]+/, placeholder: 'Не задано'}, "Имя системы", "Используется как префикс uniqueid CDR");
        this.autosystemname = new widgets.checkbox(this.subcard1, {single: true, id: 'autosystemname', value: false}, "Автоматически задавать имя системы на основании имени хоста", "В случае неудачи использует 'localhost' или 'имя системы', если оно задано");

        this.subcard2 = new widgets.section(parent,null,_("Внешний вид и язык"));
        this.nocolor = new widgets.checkbox(this.subcard2, {single: true, id: 'nocolor', value: false}, "Отключить цвета консоли");
        this.documentationlanguage = new widgets.select(this.subcard2, {id: 'documentation_language', value: [{id: 'ru_RU', title: 'Русский'}, {id: 'en_US', title: 'Английский'}], clean: true, search: false}, "Язык");
        this.forceblackbackground = new widgets.checkbox(this.subcard2, {single: true, id: 'forceblackbackground', value: false}, "Установить чёрный фон", "На терминалах со светлым фоном заставить ядро технологической платформы установить черный цвет фона, чтобы цвета в консоли выглядели правильно");
        this.defaultlanguage = new widgets.select(this.subcard2, {id: 'defaultlanguage', value: await this.asyncRequest('languages', null, 'rest/sound'), clean: true, search: false}, "Язык звуковых оповещений");       
        this.lightbackground = new widgets.checkbox(this.subcard2, {single: true, id: 'lightbackground', value: false}, "Использовать цвета совместимые со светлым фоном", "Когда используется цвет в консоли, выводятся цвета совместимые со светлым фоном. Если выключена, используются цвета которые хорошо смотрятся на черном фоне");
        
        this.subcard3 = new widgets.section(rootcontent,null,_("Ограничения платформы")); 
        this.mindtmfduration = new widgets.input(this.subcard3, {id: 'mindtmfduration', pattern: /[0-9]+/}, "Минимальная длительность сообщений DTMF (в миллисекундах)", "Если ядро технологической платформы получает сообщение DTMF с длительностью менее этого значения, значение продолжительности сообщения DTMF будет изменено на указанное в этом параметре");
        this.maxcalls = new widgets.input(this.subcard3, {id: 'maxcalls', pattern: /[0-9]+/, placeholder: 'Не ограничено'}, "Максимальное количество одновременных звонков");
        this.maxload = new widgets.input(this.subcard3, {id: 'maxload', pattern: /[0-9]+/}, "Максимальная нагрузка на процессор", "Ядро технологической платформы прекратит принимать новые вызовы, если средняя нагрузка превышает этот предел");
        this.maxfiles = new widgets.input(this.subcard3, {id: 'maxfiles', pattern: /[0-9]+/}, "Максимальное количество файлов", "Устанавливает максимальное количество дескрипторов файлов, которое разрешено открыть ядру технологической платформы. Опция является общей для установки этого предела до очень высокого значения");
        this.minmemfree = new widgets.input(this.subcard3, {id: 'minmemfree', pattern: /[0-9]+/}, "Минимальная свободная память (в Мегабайт)", "Ядро технологической платформы прекратит принимать новые вызовы, если объём свободной памяти упадёт ниже этой отметки");     
        
        this.subcard4 = new widgets.section(rootcontent,null,_("Поведение ядра"));
        this.dontwarn = new widgets.checkbox(this.subcard4, {single: true, id: 'dontwarn', value: false}, "Отключить предупреждения");
        this.dumpcore = new widgets.checkbox(this.subcard4, {single: true, id: 'dumpcore', value: false}, "Выполнить дамп ядра при сбое");
        this.languageprefix = new widgets.checkbox(this.subcard4, {single: true, id: 'languageprefix', value: false}, "Перфикс языка в пути к файлу перед подкаталогом", "Если включен, то перфикс языка находится перед подкаталогом, например ../ru/digits/1.gsm.\n Если выключен, то префикс после имени каталога, например: (digits/ru/1.gsm).");
        this.transmitsilence = new widgets.checkbox(this.subcard4, {single: true, id: 'transmit_silence', value: false}, "Транслировать тишину в линию", "Транслирует комфортную тишину вместо сигнализации о наличии тишины в линии");
        this.transcode_via_sln = new widgets.checkbox(this.subcard4, {single: true, id: 'transcode_via_sln', value: false}, "Определить перекодировку через SLINEAR");
        this.hideconnect = new widgets.checkbox(this.subcard4, {single: true, id: 'hideconnect', value: false}, "Не показывать сообщения о подключении удаленных консолей");
        this.lockconfdir = new widgets.checkbox(this.subcard4, {single: true, id: 'lockconfdir', value: false}, "Заблокировать каталог с конфигурационными файлами");
        this.livedangerously = new widgets.checkbox(this.subcard4, {single: true, id: 'live_dangerously', value: false}, "Включить выполнение «опасных» функций из внешних источников", "Некоторые функции и приложения (например, SHELL) опасны тем, что могут предоставлять дополнительные привилегии");
        this.stdexten = new widgets.select(this.subcard4, {id: 'stdexten', value: [{id: 'gosub', title: 'GoSub'}, {id: 'macro', title: 'Macro'}], clean: true, search: false}, "Как вызывать подпрограмму stdexten", "macro - вызывать с помощью макроса, предназначено для старых версий ядра технологической платформы. gosub - вызывать с помощь GoSub");
        this.entityid = new widgets.select(this.subcard4, {id: 'entityid', value: await this.asyncRequest('mac-get'), clean: true, search: false}, "ID объекта системы");
        this.rtpptdynamic = new widgets.input(this.subcard4, {id: 'rtp_pt_dynamic', pattern: /[0-9]+/}, "Количество разрешенных форматов при согласовании кодека");
        this.cachemediaframes = new widgets.checkbox(this.subcard4, {single: true, id: 'cache_media_frames', value: false}, "Кэшировать медиа файлы");
        this.cacherecordfiles = new widgets.checkbox(this.subcard4, {single: true, id: 'cache_record_files', value: false}, "Кэшировать записи", "Когда идет запись, файл сохраняется в директорию кэша записей");
        this.recordcachedir = new widgets.input(this.subcard4, {id: 'record_cache_dir', pattern: /[0-9/_A-z]+/}, "Директория кэша записей");
      }      

      </script>
    <?php
  }

}

?>