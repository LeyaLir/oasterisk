<?php

namespace core;

class SyslogSelect extends \view\ViewPort {

  public static function getViewLocation() {
    return 'logs/select';
  }

  public static function getAPI(){
    return 'logs/select';
  }

  public function implementation() {
    ?>
      <script>
      
      async function init(parent, data) {

        this.logtypes = [
          {id: 'console', title: _('Отладочная консоль')},
          {id: 'syslog', title: _('Системный журнал')},
          {id: 'custom', title: _('Пользовательский журнал')}
        ];

        this.options = new widgets.select(parent, {id: 'logtype', inline: true, options: this.logtypes, value: 'console'});
        this.options.onChange = (sender) => {
          if(sender.getValue()=='custom') {
            this.customname.setValue('');
            this.customname.show();
          } else {
            this.customname.hide();
          }
        }

        this.customname = new widgets.input(parent, {id: 'name', value: '', inline: true});
        this.customname.hide();

      }

      function setValue(value) {
        return true;
      }

      function getValue() {
        let result = this.options.getValue();
        if(result == 'custom') result = this.customname.getValue();
        if(result.trim() == '') result = null;
        return result;
      }

    <?php
  }
}

?>