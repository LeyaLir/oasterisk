<?php

namespace core;

class GroupsSecuritySettings extends \view\Collection {

  public static function getLocation() {
    return 'settings/security/groups';
  }

  public static function getAPI() {
    return 'security/group';
  }

  public static function getViewLocation() {
    return 'groups';
  }

  public static function getMenu() {
    return (object) array('name' => 'Группы безопасности', 'prio' => 2, 'icon' => 'oi oi-people');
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
        this.privs = await this.asyncRequest('privileges');
        for(let i in this.privs) {
          let priv = {id: this.privs[i]};
          switch(priv.id) {
            case 'system_info': priv.title = _('Получении информации о состоянии АТС'); break;
            case 'system_control': priv.title = _('Управление АТС'); break;
            case 'realtime': priv.title = _('Получение событий реального времени'); break;
            case 'agent': priv.title = _('Оператор очереди вызовов'); break;
            case 'dialing': priv.title = _('Осуществление исходящих вызовов'); break;
            case 'message': priv.title = _('Отправка текстовых сообщений'); break;
            case 'settings_reader': priv.title = _('Чтение настроек'); break;
            case 'settings_writer': priv.title = _('Запись настроек'); break;
            case 'dialplan_reader': priv.title = _('Чтение номерного плана'); break;
            case 'dialplan_writer': priv.title = _('Запись номерного плана'); break;
            case 'security_reader': priv.title = _('Чтение настроек безопасности'); break;
            case 'security_writer': priv.title = _('Изменение настроек безопасности'); break;
            case 'cdr': priv.title = _('Доступ к аналитике'); break;
            case 'invoke_commands': priv.title = _('Запуск приложений'); break;
            case 'debug': priv.title = _('Отладка'); break;
            default: priv.title = priv.id;
          }
          this.privs[i] = priv;
        }
        this.miniprivs = [
          {id: 'manage', title: _('Управление')},
          {id: 'read', title: _('Чтение настроек')},
          {id: 'write', title: _('Изменение настроек')},
          {id: 'cdr', title: _('Статистика')}
        ];
        this.rights = {};
        this.rights.manage = ['system_info', 'system_control', 'realtime', 'agent', 'dialing', 'message', 'invoke_commands'];
        this.rights.read = ['settings_reader', 'dialplan_reader', 'security_reader'];
        this.rights.write = ['settings_writer', 'dialplan_writer', 'security_writer'];
        this.rights.cdr = ['cdr'];
        this.id = new widgets.input(parent, {id: 'id', pattern: '[a-zA-Z0-9_-]+', placeholder: 'unique_id'}, "Наименование профиля безопасности", "Уникальный идентификатор профиля безопасности в системе");
        this.id.onInput=this.checkRole;
        this.name = new widgets.input(parent, {id: 'name'}, "Отображаемое имя");
        this.name.onInput=this.checkRole;
        this.section = new widgets.section(parent, null);
        this.scope = new widgets.tree(this.section, {id: 'scope', options: await this.asyncRequest('scopes'), checkbox: true}, "Область видимости профиля безопасности", "Область видимости ограничивает набор привилегий указанными частями графического интерфейса. Например - изменение настроек только учетных записей SIP.<br>Если область видимости не задана, доступ предоставляется ко всем загруженным модулям в зависимости от набора привилегий.");
        this.scope.onTestSelect = this.scopeTestChange;
        this.scope.onSelect = this.scopeSelect;
        this.scope.onUnselect = this.scopeUnselect;
        this.privileges = new widgets.list(this.section, {id: 'privileges', options: [], checkbox: true}, "Набор привилегий безопасности", "Задаёт набор привилегий доступных пользователю");
        this.privileges.onChange = this.privilegeChange;
      }

      function setValue(data) {
        this.data = data;
        if(typeof data.old_id == 'undefined') return;
        this.id.setValue(data.id);
        this.name.setValue(data.name);
        this.scope.setValue([].concat(data.scope, data.objects));
        this.updatePrivileges();
        this.checkRole(this.id);
      }

      function setMode(mode) {
        switch(mode) {
          case 'basic': {
            this.id.hide();
          } break;
          case 'advanced': {
            this.id.hide();
          } break;
          case 'expert': {
            this.id.show();
          } break;
        }
        let items=this.scope.tree.getChildren(this.scope.tree);
        for(let i=0; i<items.length; i++) {
          if(this.getOption(items[i]).type == 'object') {
            let node = this.scope.tree.getNodeById(items[i]);
            if(mode != 'basic') {
              node.show();
              node.parent().parent().find('span[data-role=expander] > i').show();
            } else {
              node.hide();
              node.parent().parent().find('span[data-role=expander] > i').hide();
            }
          }
        }
        this.updatePrivileges();
        this.checkRole(this.id);
      }

      function getOption(item, root) {
        let option = null;
        if((typeof root == 'undefined')||(root == null)) root = this.scope.options;
        for(let i in root) {
          let entry = root[i];
          if(entry.id == item) {
            option = entry;
            break;
          }
          if((typeof entry.value != 'undefined')&&(entry.value)&&(entry.value.length>0)) option = this.getOption(item, entry.value);
          if(option) break;
        };
        return option;
      }

      function updatePrivileges() {
        switch(viewMode) {
          case 'basic':
          case 'advanced': {
            this.data.miniprivs = [].concat(this.miniprivs);
            if(typeof this.data.privileges != 'undefined') {
              let rights = []; this.rights.manage.forEach(right => { if(this.data.privileges.indexOf(right)!=-1) rights.push(right);});
              this.data.miniprivs[0].checked = this.rights.manage.equals(rights)?true:((rights.length>0)?null:false);
              rights = []; this.rights.read.forEach(right => {if(this.data.privileges.indexOf(right)!=-1) rights.push(right);});
              this.data.miniprivs[1].checked = this.rights.read.equals(rights)?true:((rights.length>0)?null:false);
              rights = []; this.rights.write.forEach(right => { if(this.data.privileges.indexOf(right)!=-1) rights.push(right);});
              this.data.miniprivs[2].checked = this.rights.write.equals(rights)?true:((rights.length>0)?null:false);
              rights = []; this.rights.cdr.forEach(right => { if(this.data.privileges.indexOf(right)!=-1) rights.push(right);});
              this.data.miniprivs[3].checked = this.rights.cdr.equals(rights)?true:((rights.length>0)?null:false);
              this.privileges.setValue({options: this.miniprivs, value: this.data.miniprivs});           
            }
          } break;
          case 'expert': {
            this.privileges.setValue({options: this.privs, value: this.data.privileges});
          } break;
        }
      }

      function checkRole(sender) {
        var candel=true;
        switch(this.data.id) {
          case '':
          case 'full_control':
          case 'admin':
          case 'technician':
          case 'operator':
          case 'manager': {
            candel=false;
          } break;
        }
        if(candel) {
          enableRemove();
        } else {
          disableRemove();
        }
        if(viewMode != 'expert') {
          switch(this.data.id) {
            case 'full_control':
            case 'admin':
            case 'technician':
            case 'operator':
            case 'manager': {
              if(this.data.name == this.name.getValue()) {
                disableApply();
                this.scope.disable();
                this.privileges.disable();
                this.id.setValue(this.data.id);
              } else {
                enableApply();
                this.scope.enable();
                this.privileges.enable();             
                this.name.enable();
                this.id.setValue('');
              }
            } break;
            default: {
              if(!this.data.readonly) {
                enableApply();
                this.scope.enable();
                this.privileges.enable();
                this.name.enable();
              }
            }
          }
        } else {
          switch(this.id.getValue()) {
            case 'full_control':
            case 'admin':
            case 'technician':
            case 'operator':
            case 'manager': {
              disableApply();
              this.scope.disable();
              this.privileges.disable();
              this.name.disable();
            } break;
            default: {
              if(!this.data.readonly) {
                enableApply();
                this.scope.enable();
                this.privileges.enable();
                this.name.enable();
              }
            }
          }
        }
      }

      function getValue() {
        let data = {};
        data.id = this.id.getValue();
        data.name = this.name.getValue();
        data.scope = this.scope.getValue();
        data.objects = this.data.objects;
        data.privileges = this.data.privileges;
        return data;
      }

      function scopeUnselect(sender, item) {
        this.scopeSelectionChange(sender, item, 'unselect');
      }

      function scopeSelect(sender, item) {
        this.scopeSelectionChange(sender, item, 'select');
      }

      function scopeSelectionChange(sender, item, mode) {
        var allisobject = true;
        var items=sender.tree.getSelections();
        var checked=sender.tree.getCheckedNodes();
        if(mode=='select') {
          items.push(item);
        } else {
          var j=items.indexOf(item);
          if(j!=-1) items.splice(j, 1);
        }
      }

      function scopeTestChange(sender, item) {
        if(this.getOption(item.id).type == 'object') {
          return false;
        }
        return true;
      }

      function privilegeChange(sender, item) {
        if((viewMode != 'expert') && (item != null)) {
          if(item.checked === true) {
            this.rights[item.id].forEach(priv => {
              if(this.data.privileges.indexOf(priv)==-1) this.data.privileges.push(priv);
            });
          }
          if(item.checked === false) {
            this.rights[item.id].forEach(priv => {
              let pos = this.data.privileges.indexOf(priv);
              if(pos!=-1) this.data.privileges.splice(pos,1);
            });           
          }
        }
      }

      </script>
    <?php
  }

}

?>