<?php

namespace core;

class ActionCallViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'action/call';
  }

  public static function getAPI(){
    return 'ivr/action';
  }

  public function implementation() {
    ?>
      <script>
      
      async function init(parent, data) {

        this.direction = new widgets.select(parent, {id: 'direction', expand: false, search: false, options: [{id: 'staff', title: _('Сотрудник')}, {id: 'contact', title: _('Запись адресной книги')}], clean: true}, _('Кому'));
        this.timeout = new widgets.select(parent, {id: 'timeout', expand: false, search: false, options: [{id: 'default', title: _('По умолчанию')}, {id: 'limitless', title: _('Без ограничений')}, {id: 'limitless', title: _('Без ограничений')}, {id: 'x', title: _('x секунд')}], clean: true}, _('Длительность'));
        this.time = new widgets.input(parent, {id: 'time',pattern: '[0-9]+', placeholder: '10'});
        this.time.hide();
        
        this.timeout.onChange = this.onTimeoutSelect;
        this.options = new widgets.collection(parent, {id: 'options', options: [true], value: [], expand: true}, null);
      
      }

      function onTimeoutSelect(sender) {
        console.log(sender.getValue());
        if (sender.getValue() == 'x'){
          this.time.show();
        } else {
          this.time.hide();
        }
      }


    <?php
  }
}

?>