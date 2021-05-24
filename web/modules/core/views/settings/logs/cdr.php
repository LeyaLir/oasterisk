<?php

namespace core;

class CDRSettings extends \view\Collection {
 
  public static function getLocation() {
    return 'settings/logs/cdr';
  }


  public static function getAPI() {
    return 'logs/cdr';
  }

  public static function getViewLocation() {
    return 'logs/cdr';
  }

  public static function getMenu() {
    return (object) array('name' => 'Детализация вызовов', 'prio' => 2, 'icon' => 'oi oi-spreadsheet', 'mode' => 'expert');
  }
  
  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function reloadConfig() {
    $this->ami->send_request('Command', array('Command' => 'cdr reload'));
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {
        this.old_id = null;
        this.settings = new widgets.section(parent, null);
      }

      async function setValue(data) {
        this.id = currentID();
        if(Object.keys(data).length) {
          let cdrView;
          let cdrData;
          if(this.old_id != this.id) {
            [cdrView, cdrData] = await Promise.all([require('cdr/'+this.id.toLowerCase(), this.settings), asyncRequest('get', {id: this.id})]);
          } else {
            cdrView = this.settings.view;
            cdrData = await this.asyncRequest('get', {id: this.id});
          }
          this.old_id = this.id;
          cdrView.setValue(cdrData);
          if(data.readonly) this.parent.disable(); else this.parent.enable();
        }
      }

      function getValue() {
        let result = {};
        result = this.settings.getValue();
        result.id = this.id;
        return result;
      }

      </script>
    <?php
  }

}

?>