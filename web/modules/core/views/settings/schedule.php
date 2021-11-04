<?php

namespace core;

class ScheduleSettings extends \view\Collection {
  
  public static function getLocation() {
    return 'settings/schedule';
  }

  public static function getAPI() {
    return 'schedule';
  }

  public static function getViewLocation() {
    return 'schedule';
  }

  public static function getMenu() {
    return (object) array('name' => 'Расписание', 'prio' => 4, 'icon' => 'oi oi-document', 'mode' => 'expert');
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

        this.title = new widgets.input(parent, {id: 'title', expand: true}, "Имя");
        //this.scheduleid = new widgets.input(parent, {id: 'id'}, "Внутренний идентификатор класса");
        this.enabled = new widgets.buttons(parent, {id: 'enabled', clean: true, expand: true, value: [{id: false, title: _('off',"Выключено"), checked: true},{id: true, title: _('on',"Включено")}]}, "Режим активности расписания");
        this.start = new widgets.select(parent, {id: 'start', expand: true, value: [{id: 'manual', title: 'Вручную'}, {id: 'once', title: 'Однократно'}, {id: 'daily', title: 'Ежедневно'},  {id: 'periodic', title: 'Периодически'}, {id: 'odd', title: 'По нечетным дням'}, {id: 'even', title: 'По чётным дням'}]}, "Режим запуска");
        this.start.onChange = (e) => { 
          switch (e.getValue()){
            case 'manual': {
              this.startat.hide();
              this.days.hide();
              this.weekdays.hide();
              this.stop.hide();
              this.stopat.hide();
            } break;
            case 'once': {
              this.startat.show();
              this.days.hide();
              this.weekdays.hide();
              this.stop.hide();
              this.stopat.setValue({from: null});
              this.stopat.hide();
            } break
            case 'periodic': {
              this.startat.show();
              this.days.show();
              this.weekdays.hide();
              this.stop.show();
              this.stopat.setValue({from: this.startat});
              this.stop.onChange(this.stop);
            } break
            default: {
              this.startat.show();
              this.days.hide();
              this.weekdays.show();
              this.stop.show();
              this.stopat.setValue({from: this.startat});
              this.stop.onChange(this.stop);
            } break;
          }
        };
        this.startat = new widgets.datetime(parent, {id: 'startat', format: 'DD.MM.YYYY HH:mm:ss', value: new moment()}, "Время запуска");
        
        this.days = new widgets.section(parent,null);
        this.days.node.classList.add('row');
        this.workday = new widgets.input(this.days, {id: 'workday', pattern: '[0-9]+'}, "Рабочие дни");
        this.weekend = new widgets.input(this.days, {id: 'weekend', pattern: '[0-9]+'}, "Нерабочие дни");
        
        this.stop = new widgets.select(parent, {id: 'stop', expand: true, value: [{id: 'manual', title: 'Вручную'}, {id: 'once', title: 'По достижении даты'}]}, "Режим останова");
        this.stop.onChange = (e) => { 
          if(e.getValue() == 'once') {
            this.stopat.show();
          } else {
            this.stopat.hide();
          }
        };
        this.stopat = new widgets.datetime(parent, {id: 'stopat', format: 'DD.MM.YYYY HH:mm:ss', value: new moment().endOf('day')}, _("Время окончания"));

        this.weekdays = new widgets.section(parent, null);
        this.weekdays.node.classList.add('form-group');
        this.weekdays.node.classList.add('text-center');
        this.startbyweek = new widgets.buttons(this.weekdays, {id: 'startbyweek', clean: true, multiple: true, value: [
        {id: 'mon', title: _('monday',"Понедельник"), shorttext: _('mon',"Пн"), checked: true},
        {id: 'tue', title: _('tuesday',"Вторник"), shorttext: _('tue',"Вт"), checked: true},
        {id: 'wed', title: _('wednessday',"Среда"), shorttext: _('wed',"Ср"), checked: true},
        {id: 'thu', title: _('thusday',"Четверг"), shorttext: _('thu',"Чт"), checked: true},
        {id: 'fri', title: _('friday',"Пятница"), shorttext: _('fri',"Пт"), checked: true},
        {id: 'sat', title: _('saturday',"Суббота"), shorttext: _('sat',"Сб"), checked: false},
        {id: 'sun', title: _('sunday',"Воскресенье"), shorttext: _('sun',"Вс"), checked: false}
        ]});
        this.repeat = new widgets.toggle(parent, {single: true, id: 'repeat', value: false, expand: true}, "Режим повтора");
        this.repeat.onChange = (e) => { 
          if(e.getValue() == true) {
            this.repeatsection.show();
          } else {
            this.repeatsection.hide();
          }
        };
        this.repeatsection = new widgets.section(parent, null);
        this.repeatbyselect = new widgets.select(this.repeatsection, {id: 'repeatbyselect',value: [{id: 'period', title: 'Каждые'}, {id: 'delay', title: 'Через'}]}, "Повторять");
        this.repeatbyselect.inputdiv.classList.add('input-group');
        this.repeatbyselect.inputbox = new widgets.input(this.repeatbyselect.inputdiv, {id: 'repeatby', inline: true, pattern: '[0-9]+', placeholder: 'Немедленно'}, null); 
        this.repeatforselect = new widgets.select(this.repeatsection, {id: 'repeatforselect',value: [{id: 'duration', title: 'Общей длительностью'}, {id: 'count', title: 'Количества запусков'}]}, "Ограничить по времени");
        this.repeatforselect.inputdiv.classList.add('input-group');
        this.repeatforselect.inputbox = new widgets.input(this.repeatforselect.inputdiv, {id: 'repeatfor', inline: true, pattern: '[0-9]+', placeholder: 'Без ограничений'}, null);  
        this.finish = new widgets.select(this.repeatsection, {id: 'finish', value: this.context_data}, "Контекст завершения расписания");

        //this.destination = new widgets.peer(parent, {id: 'destination'}, _("Контакт назначения"));
        this.context = new widgets.select(parent, {id: 'context', value: this.context_data}, "Контекст вызова");
        this.action = new widgets.select(parent, {id: 'action', value: this.context_data}, "Контекст действия");
        this.trigger = new widgets.select(parent, {id: 'trigger', value: this.trigger_data}, "Класс запускаемого триггера");  
        this.variables = new widgets.keyvaluelist(parent, {id: 'variables', valuefilter: this.valuefilter, multiple: false, value: [], expand: true}, _("Переменные"));  
        
        parent.hide();

        this.onAdd = this.addSchedule;
        this.onRemove = this.removeSchedule;
      }

      function valuefilter(sender, value) {       
        let arr = [...value.matchAll('(\\[[^\\(\\]]*\\]|\\([^\\(\\]]*\\)|[^\\[\\(]+)+')];
        if(arr.length==0) return true;
        return arr[0][0]==value;
      }

      function setValue(data) {
        if ((typeof data == 'undefined')||(data == null)) return;
        if(data.start=='periodic') {
          let period = data.startby.split('/');
          data.workday = period[0];
          data.weekend = period[1];
          data.startbyweek = ["mon","tue","wed","thu","fri"];
        } else {
          data.startbyweek = data.startby;
          data.workday = 2;
          data.weekend = 2;
        }
        super.setValue(data);
        this.startat.setValue({from: new moment().subtract(10, 'y'), for: new moment().add(10, 'y')});

        if (typeof data.repeatfor != 'undefined') {
          this.repeatforselect.setValue((data.repeatfor.indexOf('+')==0)?'count':'duration');
          this.repeatforselect.inputbox.setValue(Number.parseInt(data.repeatfor));
        } 
        if (typeof data.repeatby != 'undefined') {
          this.repeatbyselect.setValue((data.repeatby.indexOf('+')==0)?'delay':'period');
          this.repeatbyselect.inputbox.setValue(Number.parseInt(data.repeatby));
        }
        //ToDO выставление загруженной даты в виджет
        if(this.startat.getMoment().diff(new moment())<0) {
          this.startat.setValue({from: this.startat.getMoment()});
        } else {
          this.startat.setValue({startat: {from: new moment()}});
        }
        this.stop.onChange(this.stop);
        this.start.onChange(this.start);
        this.repeat.onChange(this.repeat);
        if(data.readonly) this.parent.disable(); else this.parent.enable();
      }

      function getValue() {
        let result = this.parent.getValue();
        result.id = this.data.id;

        result.startat = this.startat.getMoment().format('YYYY-MM-DDTHH:mm:ss');
        result.stopat = this.stopat.getMoment().format('YYYY-MM-DDTHH:mm:ss');
        let utcoffset = (new moment()).utcOffset();
        let offset = Math.trunc(Math.abs(utcoffset)/60).zeroPad(10) + Math.trunc(Math.abs(utcoffset)%60).zeroPad(10);
        if(utcoffset>0) {
          offset = '+'+offset;
        } else {
          offset = '-'+offset;
        }
        result.startat += offset;
        result.stopat += offset;

        if (result.start == 'periodic'){
          result.startby = result.workday+'/'+result.weekend;
        } else {
          result.startby = result.startbyweek;
        }

        result.repeatby = ((result.repeatbyselect == 'delay')?'+':'')+this.repeatbyselect.inputbox.getValue();
        result.repeatfor = ((result.repeatforselect == 'count')?'+':'')+this.repeatforselect.inputbox.getValue();

        return result;
      }

      function addSchedule() {
        this.setValue({id: null, title: 'Новое расписание', zones: [], enabled: false, start: "manual", startat: "", workday: 2, weekend: 2, startbyweek: ["mon","tue","wed","thu","fri"], repeat: false, repeatfor: "", repeatby: "", stop: "manual", stopat: "", context: "", action: "", trigger: "", destination: "", variables: []});
        setCurrentID(null);
        this.parent.show();
      };

      async function removeSchedule() {
        let modalresult = await showdialog('Удаление расписания','Вы уверены что действительно хотите удалить это расписание?',"error",['Yes','No']);
        if(modalresult=='Yes') {
          this.remove();
        }
      }
    
      </script>
    <?php
  }
}

?>