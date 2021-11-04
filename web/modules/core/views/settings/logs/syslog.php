<?php

namespace core;

class SyslogSettings extends \view\View {

  public static function getLocation() {
    return 'settings/logs/syslog';
  }

  public static function getAPI() {
    return 'logs/syslog';
  }

  public static function getViewLocation() {
    return 'logs/syslog';
  }


  public static function getMenu() {
    return (object) array('name' => 'Системный журнал', 'prio' => 1, 'icon' => 'oi oi-bookmark', 'mode' => 'expert');
  }
  
  public static function check() {
    $result = true;
    $result &= self::checkPriv('security_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {

        this.datelist = [
          {id: "%Y.%m.%d %H:%M:%S"},
          {id: "%Y.%m.%d %H.%M.%S"},
          {id: "%Y-%m-%d %H:%M:%S"},
          {id: "%Y-%m-%d %H.%M.%S"},
          {id: "%Y/%m/%d %H:%M:%S"},
          {id: "%Y-%m-%dT%H:%M:%S"},
          // {id: "%Y.%m.%d %H:%M:%S:%3q"},
          {id: "%Y%m%dT%H%M%S"},
          {id: "%d.%m.%Y %H:%M:%S"},
          // {id: "%d.%m.%y %H:%M:%S"},
          {id: "%d.%m.%Y %H.%M.%S"},
          {id: "%d.%m.%Y %H,%M,%S"},
          {id: "%d-%m-%Y %H:%M:%S"},
          {id: "%d-%m-%Y %H.%M.%S"},
          {id: "%d/%m/%Y %H:%M:%S"},
          {id: "%d%m%YT%H%M%S"},
          {id: "%m.%d.%Y %H:%M:%S"},
          {id: "%m-%d-%Y %H:%M:%S"},
          {id: "%m/%d/%Y %H:%M:%S"},
          {id: "%m%d%YT%H%M%S"},
          {id: "%a, %d %b %Y %H:%M:%S"},
          {id: "%a, %d.%b.%Y %H:%M:%S"}
        ];
        this.logcommon = [
          {id: "notice", title: "Уведомления"},
          {id: "warning", title: "Предупреждения"},
          {id: "error", title: "Ошибки"},
          {id: "debug", title: "Отладка"},
          {id: "security", title: "Безопасность"},
          {id: "dtmf", title: "Нажатие клавиш"},
          {id: "fax", title: "Передача факса"}
        ];
        this.logverbose = {id: "verbose", title: "Подробности"};
        this.logextra = [
          {id: "verbose(1)", title: "Подробности (уровень 1)"},
          {id: "verbose(2)", title: "Подробности (уровень 2)"},
          {id: "verbose(3)", title: "Подробности (уровень 3)"},
          {id: "verbose(4)", title: "Подробности (уровень 4)"},
          {id: "verbose(5)", title: "Подробности (уровень 5)"},
          {id: "verbose(6)", title: "Подробности (уровень 6)"},
          {id: "verbose(7)", title: "Подробности (уровень 7)"},
          {id: "verbose(8)", title: "Подробности (уровень 8)"},
          {id: "verbose(9)", title: "Подробности (уровень 9)"},
        ];
        this.logall = {id: "*", title: "Все"};
        this.logdata = [];
        this.logdata.push(this.logall);
        this.logdata.push.apply(this.logdata, this.logcommon);
        this.logdata.push(this.logverbose);
        this.logdata.push.apply(this.logdata, this.logextra);
        this.logdata = cloneArray(this.logdata);

        let now = new Date();
        for(let i in this.datelist) {
          this.datelist[i].title = this.fromatLogDate(this.datelist[i].id, now);
        }

        this.subcard1 = new widgets.section(parent,'general',_("Основные параметры"));

        this.dateformat = new widgets.select(this.subcard1, {id: 'dateformat', value: this.datelist, search:false}, "Формат даты");
        this.use_callids = new widgets.checkbox(this.subcard1, {single: true, id: 'use_callids', value: false}, "Сохранять Asterisk Unique Call-Id");
        this.appendhostname = new widgets.checkbox(this.subcard1, {single: true, id: 'appendhostname', value: false}, "Добавлять имя хоста к имени файлов журнала");
        this.queue_log = new widgets.checkbox(this.subcard1, {single: true, id: 'queue_log', value: false}, "Включить журнал очереди");
        this.queue_log_to_file = new widgets.checkbox(this.subcard1, {single: true, id: 'queue_log_to_file', value: false}, "Всегда записывать журнал очереди в файл", "Определяет, должен ли журнал очереди записываться в файл, даже если присутствует серверная  часть Realtime.");
        this.queue_log_name = new widgets.input(this.subcard1, {id: 'queue_log_name', pattern: '[0-9_A-z]+', placeholder: 'Не задано'}, "Имя журнала очереди");
        this.queue_log_realtime_use_gmt = new widgets.checkbox(this.subcard1, {single: true, id: 'queue_log_realtime_use_gmt', value: false}, "При использовании Realtime журнала очереди сохранять GMT дату, а не локальное время");
        this.rotatestrategy = new widgets.select(this.subcard1, {id: 'rotatestrategy', value: [{id: 'none', title: 'Не применять'}, {id: 'sequential', title: 'Нумеровать по возрастающей'}, {id: 'rotate', title: 'Нумеровать по убывающей'}, {id: 'timestamp', title: 'Использовать дату вместо номера'}],search: false}, "Ротация логов"); 
        this.rotatestrategy.onChange = (e) => { 
          if(e.getValue() != 'none') {
            this.exec_after_rotate.show();
          } else {
            this.exec_after_rotate.hide();
          }
        };
        this.exec_after_rotate = new widgets.input(this.subcard1, {id: 'exec_after_rotate', pattern: '[a-zA-Z0-9_/${}-]+'}, "Выполнить команду после ротации");
        this.logger_queue_limit = new widgets.input(this.subcard1, {id: 'logger_queue_limit',pattern: '[0-9]+'}, "Лимит на длину очереди на запись в файлы журнала");

        this.subcard2 = new widgets.section(parent,null,_("Файлы журналов"));

        this.extra = new widgets.collection(this.subcard2, {id: 'logfiles', options: [{options: cloneArray(this.logdata), onAdd: this.addDebuggingLevel, onRemove: this.removeDebuggingLevel}], value: [], expand: true, entry: 'logs/entry', select: 'logs/select'});

      }

      function setValue(data) {
        console.log(data);
        if((typeof data.logfiles != 'undefined')&&(data.logfiles!=null)) {
          //console.log(data.logfiles.extra);
          //data.logfiles.extra = {value: data.logfiles.extra};
          //console.log(data.logfiles.extra);
          //  data.logfiles.extra.value.console = data.logfiles.console;
          //  console.log(data.logfiles.extra);
        }
        super.setValue(data);
        this.rotatestrategy.onChange(this.rotatestrategy);
      }

      function getValue() {
        let logfiles = {};
        let logdata = this.extra.getValue();
        for(let i in logdata) {
          logfiles = Object.assign.apply({}, logdata);
        }
        return {general: this.subcard1.getValue(), logfiles: logfiles};
      }

      function addZero(i) {
        if (i < 10) {
          i = "0" + i;
        }
        return i;
      }

      function getWeekday(day) {
        switch(day) {
          case 0: return _('Вс');
          case 1: return _('Пн');
          case 2: return _('Вт');
          case 3: return _('Ср');
          case 4: return _('Чт');
          case 5: return _('Пт');
          case 6: return _('Сб');
          default: return _('Вс');
        }
      }

      function getMonth(month) {
        switch(month) {
          case 1: return _('янв');
          case 2: return _('фев');
          case 3: return _('мар');
          case 4: return _('апр');
          case 5: return _('май');
          case 6: return _('июн');
          case 1: return _('июл');
          case 2: return _('авг');
          case 3: return _('сен');
          case 4: return _('окт');
          case 5: return _('ноя');
          case 6: return _('дек');
          default: return _('');
        }
      }

      function fromatLogDate(format, dt) {
        let result = format;
        result = result.replace('%H', this.addZero(dt.getHours()));
        result = result.replace('%M', this.addZero(dt.getMinutes()));
        result = result.replace('%S', this.addZero(dt.getSeconds()));
        result = result.replace('%d', this.addZero(dt.getDate()));
        result = result.replace('%m', this.addZero(dt.getMonth()));
        result = result.replace('%Y', dt.getFullYear());
        result = result.replace('%a', this.getWeekday(dt.getDay()));
        result = result.replace('%b', this.getMonth(dt.getMonth()));
        return result;
      }

      function addDebuggingLevel(sender, item) {
        let items = sender.getValue();
        if(item.id == '*') {
          items = [];
          items.push.apply(items, this.logcommon);
          items.push(this.logverbose);
          items = cloneArray(items);
          for(item in items) {
            items[item].checked = true;
          }
          items.push.apply(items, cloneArray([this.logall]));
        } else if(item.id.search('verbose')==0) {
          let newitems = [];
          newitems.push(this.logall);
          newitems.push.apply(newitems, this.logcommon);
          item.checked = true;
          newitems.push(item);
          newitems = cloneArray(newitems);
          for(item in items) {
            let i = findById(newitems, items[item]);
            if(i!=-1) {
              newitems[i].checked = true;
            }
          }
          items = newitems;
        } else {
          return true;
        }
        sender.setValue({value: items, clean: true});
        return false;
      }

      function removeDebuggingLevel(sender, item) {
        if(item.id.search('verbose')==0) {
          let items = sender.getValue();
          let newitems = cloneArray(this.logdata);
          for(itemid in items) {
            let i = findById(newitems, items[itemid]);
            if((items[itemid]!=item.id)&&(i!=-1)) {
              newitems[i].checked = true;
            }
          }
          items = newitems;
          sender.setValue({value: items, clean: true});
          return false;
        }
        return true;
      }

      </script>
    <?php
  }

}

?>
