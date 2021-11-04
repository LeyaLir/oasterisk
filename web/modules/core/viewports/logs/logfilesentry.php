<?php

namespace core;

class SyslogEntry extends \view\ViewPort {

  public static function getViewLocation() {
    return 'logs/entry';
  }

  public static function getAPI(){
    return 'logs/entry';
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

        this.options = parent.widget.options[0];
        
        this.value = new widgets.collection(parent, {id: 'value', options: this.options.options, value: [], expand: true, inline: true}, '');
        this.value.onAdd = this.options.onAdd;
        this.value.onRemove = this.options.onRemove;
      }

      function setValue(data) {
        let id = findById(this.logtypes, data.key);
        this.id = data.key;
        this.value.setLabel((id != -1)?(this.logtypes[id].title):(data.key));
        this.value.setValue(data.value);
      }


    <?php
  }
}

?>