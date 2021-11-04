<?php

namespace core;

class ActionViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action';
  }

  public static function getAPI(){
    return 'ivr/action';
  }

  public function implementation() {
    ?>
      <script>
      
      async function init(parent, data) {
        
        this.stepactions = [
          {id: 'call', title: _('Позвонить')},
          {id: 'other', title: _('Прочее')},
          {id: 'goto', title: _('Перейти')},
          {id: 'playback', title: _('Воспроизвести')},
          {id: 'answer', title: _('Поднять трубку')},
          {id: 'hangup', title: _('Положить трубку')},
          {id: 'wait', title: _('Ожидание')},
          {id: 'conference', title: _('Конференц-комната')},
          {id: 'queue', title: _('Очередь вызовов')},
          {id: 'sheduler', title: _('Триггер планировщика')},
          {id: 'log', title: _('Записать в журнал')},
          {id: 'recording', title: _('Запись разговора')},
          {id: 'message', title: _('Отправить текст')},
          {id: 'set', title: _('Задать переменную')},
          {id: 'fax', title: _('Принять факс')},
          {id: 'enablefeature', title: _('Разрешить функцию')},
          {id: 'echo', title: _('Эхо-тест')},
          {id: 'sms', title: _('СМС-Центр')}
        ];

        this.type = new widgets.select(parent, {id: 'type', expand: false, search: false, options: this.stepactions, clean: true}, _('Шаг действия'));
        this.type.onChange = this.onTypeSelect;
        this.settings = new widgets.section(parent, 'action');

      }

      function setValue(data) {
        if((typeof data == 'undefined')||(data==null)) data = {};
        this.settings.clear();
        this.id = data.id;
        super.setValue(data);
        this.onTypeSelect(this.type);
      }

      async function onTypeSelect(sender) {
        let type = sender.getValue();
        let newdata = {};
        console.log('action type '.type);
        await require('action/'+type, this.settings, newdata);
        this.settings.show();
      }

    <?php
  }
}

?>