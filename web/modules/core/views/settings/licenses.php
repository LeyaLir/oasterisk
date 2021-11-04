<?php

namespace core;

class LicensesSettings extends \view\View {

  public static function getLocation() {
    return 'settings/licenses';
  }

  public static function getAPI() {
    return 'licenses';
  }

  public static function getViewLocation() {
    return 'licenses';
  }

  public static function getMenu() {
    return (object) array('name' => 'Лицензии', 'prio' => 12, 'icon' => 'oi oi-badge');
  }

  public static function check($write = false) {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    return $result;
  }

  public function implementation() {
    ?>
    <script>
      function init(parent, data) {
        this.dialog = new widgets.dialog(dialogcontent, {id: 'license-dialog'});
        this.dialog.textarea = new widgets.section(this.dialog, {id: 'licensetext', expand: true});
        this.dialog.textarea.node.id = 'license-content';
        this.dialog.textarea.node.classList.remove('d-flex');
        this.dialog.textarea.node.classList.add('d-block');
        this.dialog.textarea.node.classList.add('pl-2');
        this.dialog.textarea.node.classList.add('pr-3');

        this.dialog.textarea.node.style.height = '400px';
        this.dialog.textarea.node.style.overflowY = 'scroll';
        this.dialog.textarea.node.style.textAlign = 'justify';
        this.dialog.textarea.node.onscroll = scroll => { if(scroll.target.scrollTop == scroll.target.scrollTopMax) this.dialog.savebtn.enable(); }
        this.dialog.onSave = this.activate;

        this.licensedialog = new widgets.dialog(dialogcontent, {id: 'activate-license-dialog'});
        this.licensedialog.iframe = new widgets.section(this.licensedialog, {id: 'licenseframe', expand: true});
        this.licensedialog.mainlabel = new widgets.label(this.licensedialog, {id: 'label', expand: true}, '');
        this.licensedialog.footer.classList.add('d-none');
        this.licensedialog.timer = null;

        this.dialog.onOpen = dialog => {setTimeout(e => {dialog.textarea.node.scrollTop = 0; dialog.savebtn.disable();}, 300);};

        this.licenses = new widgets.table(parent, {id: 'licenses', expand: true, sorted: true, head: {title: _('Модуль'), company: _('Владелец'), validto: _('Действительна до'), remove: ' ', activate: ''}, value: [], clean: true}, _('Доступные лицензии'));
        this.licenses.setHeadWidth('remove', '1px');
        this.licenses.setHeadWidth('activate', '1px');
        this.licenses.setCellFilter('validto', this.filterValidTo);
        this.licenses.setCellFilter('activate', this.filterActivate);
        this.licenses.setCellFilter('remove', this.filterRemove);
        this.licenses.setCellControl('remove', {class: 'button', initval: {class: 'danger', onClick: this.revoke}, title: 'Удалить'});
        this.licenses.setCellControl('activate', {class: 'button', initval: {class: 'secondary', onClick: this.showLicense}, title: 'Активировать'});
        window.addEventListener("message", this.acceptLicense, false);
      }
     
      function acceptLicense(event) {
        if(event.origin == 'https://cert.oas.su') {
          setTimeout(e => {this.licensedialog.hide()}, 300);
          let answer=event.data;
          if(this.licensedialog.timer) {
            clearTimeout(this.licensedialog.timer);
            this.licensedialog.timer = null;
            switch(answer) {
              case "У вас отсутствуют права для получения лицензии": 
              case "Не передан запрос на сертификат": 
              case "Не удается найти сертификат на сервере":
              case "У вас отсутствуют доступные лицензии": {
                showalert('danger', _(answer));
              } break;
              case "Сертификат отозван": {
                this.sendRequest('remove', {codename: this.dialog.id}).success(function(data) {
                  showalert('success','Лицензия успешно аннулирована');
                  loadViewData();
                });
              } break;
              default: {
                this.sendRequest('upload', {codename: this.dialog.id, data: answer}).success(function() {
                  showalert('success','Лицензия успешно активирована');
                  loadViewData();
                  return false;
                });
              }
            }
          }
        }
      }

      function licenseTimeout() {
        this.licensedialog.timer = null;
        showalert('danger', _('Запрос лицензии не может быть совершен, проверьте подключение к серверу лицензирования или повторите попытку позднее.'));
      }

      function filterValidTo(value) {
        if(value == null) return _('Не активна');
        value = getDateTime(new Date(value));
        if(value == '31.12.9999 00:00:00') value = _('Бессрочная лицензия');
        return value;
      }

      function filterActivate(value, data) {
        if(data.valid) return {title: _('Просмотреть'), class: 'light'};
        else return {title: _('Активировать'), class: 'success'};
      }

      function filterRemove(value, data) {
        if(data.valid) return 'btn';
        else return '';
      }

      function checkLicense(obj) {
        if($(obj).scrollTop() >= (obj.scrollHeight - $(obj).height()-40))
          readed = true;
        if(readed) $('#license-apply').prop('disabled',false);
      }

      function showLicense(entry) {
        this.dialog.textarea.node.innerHTML = entry.rowdata.agreement;
        this.dialog.id = entry.rowdata.id;
        this.dialog.savebtn.disable();
        this.dialog.setLabel(entry.rowdata.title);
        if(entry.rowdata.valid) {
          this.dialog.savebtn.hide();
        } else {
          this.dialog.savebtn.show();
        }
        this.dialog.show();
      }

      function activate(dialog) {
        this.sendRequest('csr', {codename: dialog.id}).success(function(data) {
          this.dialog.hide();
          this.licensedialog.mainlabel.setLabel(_('Пожалуйста, подождите пока идет запрос на выдачу лицензии'));
          this.licensedialog.timer = setTimeout(this.licenseTimeout, 20000);
          this.licensedialog.show();
          this.licensedialog.iframe.node.innerHTML = "<iframe style='width: 0px; height: 0px; border: none;' src='https://cert.oas.su/license?embed=true&req="+data+"'>";
        }.bind(this));
      }

      function revoke(entry) {
        this.dialog.id = entry.rowdata.id;
        this.licensedialog.mainlabel.setLabel(_('Пожалуйста, подождите пока идет аннулирование лицензии'));
        this.licensedialog.timer = setTimeout(this.licenseTimeout, 20000);
        this.licensedialog.show();
        this.licensedialog.iframe.node.innerHTML = "<iframe style='width: 0px; height: 0px; border: none;' src='https://cert.oas.su/license?embed=true&revoke="+entry.rowdata.diskserial+"&product="+entry.rowdata.id+"'>";
      }
    </script>
    <?php
  }

}

?>
