<?php

namespace core;

class MysqlCdrEngineSettingsViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'cdr/mysql';
  }

  public static function getAPI(){
    return 'logs/mysql';
  }

  public static function check() {
    $result = true;
    $result &= self::checkModule('cdr', 'mysql', true);
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>
      async function init(parent, data) {

        this.warninglabel = new widgets.label(parent, null, _("Невозможно установить соединение с базой данных"));
        this.warninglabel.label.classList.add('text-danger');
        this.warninglabel.hide();
        
        this.hostname = new widgets.input(parent, {id: 'hostname'}, "Имя хоста", "Если сервер базы данных запущен на той же машине, что и сервер технологической платформы, для связи с локальным сокетом Unix можно задать имя хоста");
        this.dbname = new widgets.input(parent, {id: 'dbname'}, "Имя базы данных");
        this.createdbbtn = new widgets.button(this.dbname.inputdiv, {class: 'primary'}, _('Создать'));
        this.createdbbtn.onClick = function() {
          this.sendRequest('createdb', {id: 'mysql', db: this.dbname.getValue()}, 'rest/logs/cdr').success(function(data) {
          }); 
        }.bind(this);
        this.table = new widgets.input(parent, {id: 'table'}, "Имя таблицы");
        this.createtblbtn = new widgets.button(this.table.inputdiv, {class: 'primary'}, _('Создать'));
        this.createtblbtn.onClick = function() {
          this.sendRequest('createtable',{id: 'mysql', table: this.table.getValue()}, 'rest/logs/cdr').success(function(data) {
          });     
        }.bind(this);
        this.password = new widgets.input(parent, {id: 'password', password: true}, "Пароль пользователя");
        this.user = new widgets.input(parent, {id: 'user'}, "Имя пользователя");
        this.port = new widgets.input(parent, {id: 'port'}, "Порт", "Если имя хоста задано не как «localhost», тогда будет пытаться присоединиться к указанному порту или использовать порт по умолчанию.");
        this.sock = new widgets.input(parent, {id: 'sock'}, "Сокет файл", "Если имя хоста не задано или задано как «localhost», тогда будет пытаться, подсоединиться к указанному сокет файлу или использовать сокет файл по умолчанию");
        this.cdrzone = new widgets.select(parent, {id: 'cdrzone', options: [{id: 'UTC', title: _('UTC')}], search:false}, "Часовой пояс");
        this.usegmtime = new widgets.checkbox(parent, {single: true, id: 'usegmtime', value: false}, "Использовать при журналировании среднее время по Гринчичу");
        this.utf8 = new widgets.select(parent, {id: 'charset', options: [{id: 'utf8', title: _('utf8')}], search:false}, "Кодировка запросов");
        this.compat = new widgets.checkbox(parent, {single: true, id: 'compat', value: false}, "Устанавливать дату публикации записи вместо даты начала вызова");
        
      }

      function setValue(data) {
        super.setValue(data);
        switch(data.connected) {
          case 1: {
            this.createtblbtn.hide();
            this.createdbbtn.hide();
            this.warninglabel.show();
          } break;
          case 2: {
            this.createtblbtn.hide();
            this.createdbbtn.show();
            this.warninglabel.hide();
          } break
          case 3: {
            this.createtblbtn.show();
            this.createdbbtn.hide();
            this.warninglabel.hide();
          } break
          default: {
            this.createtblbtn.hide();
            this.createdbbtn.hide();
            this.warninglabel.hide();
          } break;
        }
      }

    </script>
    <?php
  }

}

?>
