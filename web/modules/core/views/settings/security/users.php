<?php

namespace core;

class UsersSecuritySettings extends \view\Collection {

  public static function getLocation() {
    return 'settings/security/users';
  }

  public static function getAPI() {
    return 'security/user';
  }

  public static function getViewLocation() {
    return 'users';
  }

  public static function getMenu() {
    return (object) array('name' => 'Пользователи', 'prio' => 1, 'icon' => 'oi oi-key');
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
        this.id = new widgets.input(parent, {id: 'id', pattern: /[a-zA-Z0-9_-]+/, placeholder: 'unique_id'}, _("Логин"), _("Уникальный идентификатор пользователя"));
        this.secret = new widgets.input(parent, {id: 'secret', password: true}, _("Пароль"));
        this.name = new widgets.input(parent, {id: 'name'}, _("Имя пользователя"));
        this.role = new widgets.select(parent, {id: 'role', search: false, options: await this.asyncRequest('menuItems', {}, 'rest/security/group')}, _("Группа безопасности"));
        this.expert = new widgets.toggle(parent, {id: 'expert', expand: true, value: false}, _('Включить экспертный режим доступа'), _('Использование экспертного режима рекомендуется включать <b>только квалифицированному персоналу</b> в области Связи или ведущему системному администратору.<br>Изменение настроек АТС в экспертном режиме <b>может привести к полной или частичной неработоспособности</b> системы связи.<br><i>Обратитесь к руководству пользователя для подробных инструкций.</i>'))
        this.displayconnects = new widgets.toggle(parent, {single: true, id: 'displayconnects', value: false}, _("Уведомления о действиях пользователя"));
        this.multiplelogin = new widgets.toggle(parent, {single: true, id: 'multiplelogin', value: false}, _("Разрешить несколько сессий"));
//        this.acl = new widgets.select(parent, {id: 'acl', search: false, options: await this.asyncRequest('menuItems', {}, 'rest/security/acl')}, _("Разрешенные IP адреса"));
        this.acl = new widgets.select(parent, {id: 'acl', search: false, options: []}, _("Разрешенные IP адреса"));
        this.permit = new widgets.collection(parent, {id: 'permit', select: 'iplist', entry: 'iplist', options: [true], value: []}, _("Разрешенные адреса"), _("Укажите адреса, с которых разрешен вход данному пользователю."));
        this.appendfunc = this.newUser;
        this.applyfunc = this.saveUser;
      }

      function setMode(mode) {
        switch(mode) {
          case 'basic': {
            this.displayconnects.hide();
            this.multiplelogin.hide();
            this.acl.hide();
            this.permit.hide();
            this.expert.hide();
          } break;
          case 'advanced': {
            this.displayconnects.hide();
            this.multiplelogin.hide();
            this.acl.show();
            this.permit.show();
            this.expert.show();
          } break;
          case 'expert': {
            this.displayconnects.show();
            this.multiplelogin.show();
            this.acl.show();
            this.permit.show();
            this.expert.show();
          } break;
        }
      }

      function setValue(data) {
        this.data = data;
        this.permit.setValue({clean: true});
        this.parent.setValue(data);
        if(data.iscurrentuser) {
          this.hasremove = false;
        } else {
          this.hasremove = true;
        }
        if(isSet(data.viewmode)) {
          this.expert.setValue(data.viewmode == 'expert');
          if(data.iscurrentuser && viewMode!=data.viewMode) setViewMode(data.viewmode);
        }
      }

      function getValue() {
        let data = this.parent.getValue();
        if(data.expert) data.viewmode = 'expert';
        else {
          if(this.data.iscurrentuser&&(viewMode!='basic')) data.viewmode = 'advanced';
          else data.viewmode = 'basic';
        }
        delete data.expert;
        if(data.acl == '') data.acl = null;
        return data;
      }

      function newUser() {
        this.parent.setValue({
          id: 'new_user',
          name: _('Новый пользователь'),
          secret: '',
          role: 'full_control',
          expert: false,
          displayconnects: false,
          multiplelogin: true,
          acl: null,
          permit: []
        });
        return true;
      }

      function saveUser() {
        let data = this.getValue();
        if(this.data.iscurrentuser && ((this.data.id != data.id) || (this.data.secret != data.secret))) {
          sendSubject(this.constructor.defaultapi, this.data.id, data).success(data => {
            logout();
            window.location = urilocation;
          });
        } else {
          sendSubject(this.constructor.defaultapi, this.data.id, data).success(data => {
            if((isSet(data)) && data && (isSet(data.id))) setCurrentID(data.id);
          });
        }
      }
    </script>
    <?php
  }

}

?>