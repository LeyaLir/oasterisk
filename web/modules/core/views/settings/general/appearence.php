<?php

namespace core;

class AppearenceSettings extends \view\View {
  
  public static function getLocation() {
    return 'settings/general/appearence';
  }

  public static function getAPI() {
    return 'general/appearence';
  }

  public static function getViewLocation() {
    return 'general/appearence';
  }

  public static function getMenu() {
    return (object) array('name' => 'Внешний вид', 'prio' => 3, 'icon' => 'oi oi-brush', 'mode' => 'advanced');
  }

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {
        this.templates = null;
        this.templatedata = null;
        this.savesystem = false;
        this.savegroup = false;
        this.savegroupbtn = null;
        this.savesystembtn = null;
        this.resetgroupbtn = null;
        this.resetsystembtn = null;
        this.defaultsettings = [];
        
        this.savedialog = new widgets.dialog(dialogcontent, null, _("Сохранение настроек"));
        this.savedialog.dialog.classList.remove('modal-lg');
        this.savedialog.dialog.classList.add('modal-md');
        this.savedialog.onSave=() => { this.sendData(0); return true; };
        this.savedialog.closebtn.setLabel(_('Отмена'));
        this.savegroupbtn = new widgets.button(this.savedialog.footer, {class: 'warning'}, _('Для группы'));
        this.savegroupbtn.onClick=() => { this.sendData(1); this.savedialog.hide(); return true; };
        this.savesystembtn = new widgets.button(this.savedialog.footer, {class: 'danger'}, _('Для системы'));
        this.savesystembtn.onClick=() => { this.sendData(2); this.savedialog.hide(); return true; };
        this.savedialog.savebtn.setLabel(_('Для себя'));
        this.savedialog.question = new widgets.label(this.savedialog, {id: 'text'}, _("Вы хотите сохранить настройки на уровне:"));
        // this.savedialog.simplify();

        this.resetdialog = new widgets.dialog(dialogcontent, null, _("Сброс настроек"));
        this.resetdialog.dialog.classList.remove('modal-lg');
        this.resetdialog.dialog.classList.add('modal-md');
        this.resetdialog.onSave=() => { this.resetData(0); return true; };
        this.resetdialog.closebtn.setLabel(_('Отмена'));
        this.resetgroupbtn = new widgets.button(this.resetdialog.footer, {class: 'warning'}, _('Для группы'));
        this.resetgroupbtn.onClick=() => { this.resetData(1); this.resetdialog.hide(); return true; };
        this.resetsystembtn = new widgets.button(this.resetdialog.footer, {class: 'danger'}, _('Для системы'));
        this.resetsystembtn.onClick=() => { this.resetData(2); this.resetdialog.hide(); return true; };
        this.resetdialog.savebtn.setLabel(_('Для себя'));
        this.resetdialog.question = new widgets.label(this.resetdialog, {id: 'text'}, _("Выберите какой вид настроек интерфейса вы хотите сбросить"));
        // this.resetdialog.simplify();

        this.templates = new widgets.select(parent, {id: 'templates', value: [], search: false}, 
            "Тема оформления");
        this.templates.hide();
        this.colorpads = new widgets.section(parent, null);

        this.colorpads.cPrimary = new widgets.colorpicker(this.colorpads, {id: 'primary', value: this.getColor('primary')}, 'Основной');
        this.colorpads.cSecondary = new widgets.colorpicker(this.colorpads, {id: 'secondary', value: this.getColor('secondary')}, 'Дополнительный');
        this.colorpads.cLight = new widgets.colorpicker(this.colorpads, {id: 'light', value: this.getColor('light')}, 'Светлый');
        this.colorpads.cDark = new widgets.colorpicker(this.colorpads, {id: 'dark', value: this.getColor('dark')}, 'Темный');
        this.colorpads.cSuccess = new widgets.colorpicker(this.colorpads, {id: 'success', value: this.getColor('success')}, 'Успешно');
        this.colorpads.cInfo = new widgets.colorpicker(this.colorpads, {id: 'info', value: this.getColor('info')}, 'Информация');
        this.colorpads.cWarning = new widgets.colorpicker(this.colorpads, {id: 'warning', value: this.getColor('warning')}, 'Внимание');
        this.colorpads.cDanger = new widgets.colorpicker(this.colorpads, {id: 'danger', value: this.getColor('danger')}, 'Ошибка');

        this.colorpads.cPrimary.onChange=this.changecolormap;
        this.colorpads.cSecondary.onChange=this.changecolormap;
        this.colorpads.cLight.onChange=this.changecolormap;
        this.colorpads.cDark.onChange=this.changecolormap;
        this.colorpads.cSuccess.onChange=this.changecolormap;
        this.colorpads.cInfo.onChange=this.changecolormap;
        this.colorpads.cWarning.onChange=this.changecolormap;
        this.colorpads.cDanger.onChange=this.changecolormap;

        this.preview = new widgets.section(parent, null);
        this.preview.list = new widgets.list(this.preview, {options: [
          {text: "Тестовый элемент списка"},
          {class: 'primary', text: "Тестовый элемент списка"},
          {class: 'secondary', text: "Тестовый элемент списка"},
          {class: 'light', text: "Тестовый элемент списка"},
          {class: 'dark', text: "Тестовый элемент списка"},
          {class: 'success', text: "Тестовый элемент списка"},
          {class: 'info', text: "Тестовый элемент списка"},
          {class: 'warning', text: "Тестовый элемент списка"},
          {class: 'danger', text: "Тестовый элемент списка"},
        ]});        

        this.preview.primaryBtn = new widgets.button(this.preview, {class: 'primary'}, 'Кнопка');
        this.preview.secondaryBtn = new widgets.button(this.preview, {class: 'secondary'}, 'Кнопка');
        this.preview.lightBtn = new widgets.button(this.preview, {class: 'light'}, 'Кнопка');
        this.preview.darkBtn = new widgets.button(this.preview, {class: 'dark'}, 'Кнопка');
        this.preview.successBtn = new widgets.button(this.preview, {class: 'success'}, 'Кнопка');
        this.preview.infoBtn = new widgets.button(this.preview, {class: 'info'}, 'Кнопка');
        this.preview.warningBtn = new widgets.button(this.preview, {class: 'warning'}, 'Кнопка');
        this.preview.dangerBtn = new widgets.button(this.preview, {class: 'danger'}, 'Кнопка');
        await this.loadTemplates();
      };
      
      function getColor(code) {
        return getComputedStyle(document.documentElement).getPropertyValue('--'+code).trim();
      }

      function setColor(code, color) {
        document.documentElement.style.setProperty('--'+code, color);
      }

      function setValue(data) {
        this.onReset = this.resetSettings;
        this.onSave = this.saveSettings;
        this.savesystem = data.savesystem;
        this.savegroup = data.savegroup;
        this.setDefaults(data.current);
        this.defaultsettings = data.defaults;
        if(!data.current || data.current.equals(data.defaults)) {
          disableReset();
        } else {
          enableReset();
        }
        enableApply();
      }

      function saveSettings() {
        this.savedialog.show();
      }

      function resetSettings() {
        this.resetdialog.show();
      }

      function getValue(savetype) {
        let data = {};
        data['link'] = this.getColor('link');
        data['primary'] = this.getColor('primary');
        data['secondary'] = this.getColor('secondary');
        data['success'] = this.getColor('success');
        data['warning'] = this.getColor('warning');
        data['danger'] = this.getColor('danger');
        data['info'] = this.getColor('info');
        data['light'] = this.getColor('light');
        data['dark'] = this.getColor('dark');
        data['link-hover'] = this.getColor('link-hover');
        data['primary-hover'] = this.getColor('primary-hover');
        data['secondary-hover'] = this.getColor('secondary-hover');
        data['success-hover'] = this.getColor('success-hover');
        data['warning-hover'] = this.getColor('warning-hover');
        data['danger-hover'] = this.getColor('danger-hover');
        data['info-hover'] = this.getColor('info-hover');
        data['light-hover'] = this.getColor('light-hover');
        data['dark-hover'] = this.getColor('dark-hover');
        data['link-active'] = this.getColor('link-active');
        data['primary-active'] = this.getColor('primary-active');
        data['secondary-active'] = this.getColor('secondary-active');
        data['success-active'] = this.getColor('success-active');
        data['warning-active'] = this.getColor('warning-active');
        data['danger-active'] = this.getColor('danger-active');
        data['info-active'] = this.getColor('info-active');
        data['light-active'] = this.getColor('light-active');
        data['dark-active'] = this.getColor('dark-active');
        data['primary-border'] = this.getColor('primary-border');
        data['secondary-border'] = this.getColor('secondary-border');
        data['success-border'] = this.getColor('success-border');
        data['warning-border'] = this.getColor('warning-border');
        data['danger-border'] = this.getColor('danger-border');
        data['info-border'] = this.getColor('info-border');
        data['light-border'] = this.getColor('light-border');
        data['dark-border'] = this.getColor('dark-border');
        data['primary-btn'] = this.getColor('primary-btn');
        data['secondary-btn'] = this.getColor('secondary-btn');
        data['success-btn'] = this.getColor('success-btn');
        data['warning-btn'] = this.getColor('warning-btn');
        data['danger-btn'] = this.getColor('danger-btn');
        data['info-btn'] = this.getColor('info-btn');
        data['light-btn'] = this.getColor('light-btn');
        data['dark-btn'] = this.getColor('dark-btn');
        data['primary-btn-hover'] = this.getColor('primary-btn-hover');
        data['secondary-btn-hover'] = this.getColor('secondary-btn-hover');
        data['success-btn-hover'] = this.getColor('success-btn-hover');
        data['warning-btn-hover'] = this.getColor('warning-btn-hover');
        data['danger-btn-hover'] = this.getColor('danger-btn-hover');
        data['info-btn-hover'] = this.getColor('info-btn-hover');
        data['light-btn-hover'] = this.getColor('light-btn-hover');
        data['dark-btn-hover'] = this.getColor('dark-btn-hover');
        data['primary-focus'] = this.getColor('primary-focus');
        data['secondary-focus'] = this.getColor('secondary-focus');
        data['success-focus'] = this.getColor('success-focus');
        data['warning-focus'] = this.getColor('warning-focus');
        data['danger-focus'] = this.getColor('danger-focus');
        data['info-focus'] = this.getColor('info-focus');
        data['light-focus'] = this.getColor('light-focus');
        data['dark-focus'] = this.getColor('dark-focus');
        data['shadow-primary'] = this.getColor('shadow-primary');
        data['shadow-secondary'] = this.getColor('shadow-secondary');
        data['shadow-success'] = this.getColor('shadow-success');
        data['shadow-warning'] = this.getColor('shadow-warning');
        data['shadow-danger'] = this.getColor('shadow-danger');
        data['shadow-info'] = this.getColor('shadow-info');
        data['shadow-light'] = this.getColor('shadow-light');
        data['shadow-dark'] = this.getColor('shadow-dark');
        data['shadow-primary-focus'] = this.getColor('shadow-primary-focus');
        data['shadow-secondary-focus'] = this.getColor('shadow-secondary-focus');
        data['shadow-success-focus'] = this.getColor('shadow-success-focus');
        data['shadow-warning-focus'] = this.getColor('shadow-warning-focus');
        data['shadow-danger-focus'] = this.getColor('shadow-danger-focus');
        data['shadow-info-focus'] = this.getColor('shadow-info-focus');
        data['shadow-light-focus'] = this.getColor('shadow-light-focus');
        data['shadow-dark-focus'] = this.getColor('shadow-dark-focus');
        data['shadow-primary-btn'] = this.getColor('shadow-primary-btn');
        data['shadow-secondary-btn'] = this.getColor('shadow-secondary-btn');
        data['shadow-success-btn'] = this.getColor('shadow-success-btn');
        data['shadow-warning-btn'] = this.getColor('shadow-warning-btn');
        data['shadow-danger-btn'] = this.getColor('shadow-danger-btn');
        data['shadow-info-btn'] = this.getColor('shadow-info-btn');
        data['shadow-light-btn'] = this.getColor('shadow-light-btn');
        data['shadow-dark-btn'] = this.getColor('shadow-dark-btn');
        data['alert-primary'] = this.getColor('alert-primary');
        data['alert-secondary'] = this.getColor('alert-secondary');
        data['alert-success'] = this.getColor('alert-success');
        data['alert-warning'] = this.getColor('alert-warning');
        data['alert-danger'] = this.getColor('alert-danger');
        data['alert-info'] = this.getColor('alert-info');
        data['alert-light'] = this.getColor('alert-light');
        data['alert-dark'] = this.getColor('alert-dark');
        data['primary-text'] = this.getColor('primary-text');
        data['secondary-text'] = this.getColor('secondary-text');
        data['success-text'] = this.getColor('success-text');
        data['warning-text'] = this.getColor('warning-text');
        data['danger-text'] = this.getColor('danger-text');
        data['info-text'] = this.getColor('info-text');
        data['light-text'] = this.getColor('light-text');
        data['dark-text'] = this.getColor('dark-text');
        data['primary-link-text'] = this.getColor('primary-link-text');
        data['secondary-link-text'] = this.getColor('secondary-link-text');
        data['success-link-text'] = this.getColor('success-link-text');
        data['warning-link-text'] = this.getColor('warning-link-text');
        data['danger-link-text'] = this.getColor('danger-link-text');
        data['info-link-text'] = this.getColor('info-link-text');
        data['light-link-text'] = this.getColor('light-link-text');
        data['dark-link-text'] = this.getColor('dark-link-text');
        data['primary-hover-text'] = this.getColor('primary-hover-text');
        data['secondary-hover-text'] = this.getColor('secondary-hover-text');
        data['success-hover-text'] = this.getColor('success-hover-text');
        data['warning-hover-text'] = this.getColor('warning-hover-text');
        data['danger-hover-text'] = this.getColor('danger-hover-text');
        data['info-hover-text'] = this.getColor('info-hover-text');
        data['light-hover-text'] = this.getColor('light-hover-text');
        data['dark-hover-text'] = this.getColor('dark-hover-text');
        data['tooltip-primary'] = this.getColor('tooltip-primary');
        data['tooltip-secondary'] = this.getColor('tooltip-secondary');
        data['tooltip-success'] = this.getColor('tooltip-success');
        data['tooltip-warning'] = this.getColor('tooltip-warning');
        data['tooltip-danger'] = this.getColor('tooltip-danger');
        data['tooltip-info'] = this.getColor('tooltip-info');
        data['tooltip-light'] = this.getColor('tooltip-light');
        data['tooltip-dark'] = this.getColor('tooltip-dark');
        data['table-primary-cell'] = this.getColor('table-primary-cell');
        data['table-secondary-cell'] = this.getColor('table-secondary-cell');
        data['table-success-cell'] = this.getColor('table-success-cell');
        data['table-warning-cell'] = this.getColor('table-warning-cell');
        data['table-danger-cell'] = this.getColor('table-danger-cell');
        data['table-info-cell'] = this.getColor('table-info-cell');
        data['table-light-cell'] = this.getColor('table-light-cell');
        data['table-dark-cell'] = this.getColor('table-dark-cell');
        data['table-primary-head'] = this.getColor('table-primary-head');
        data['table-secondary-head'] = this.getColor('table-secondary-head');
        data['table-success-head'] = this.getColor('table-success-head');
        data['table-warning-head'] = this.getColor('table-warning-head');
        data['table-danger-head'] = this.getColor('table-danger-head');
        data['table-info-head'] = this.getColor('table-info-head');
        data['table-light-head'] = this.getColor('table-light-head');
        data['table-dark-head'] = this.getColor('table-dark-head');
        data['table-primary-hover'] = this.getColor('table-primary-hover');
        data['table-secondary-hover'] = this.getColor('table-secondary-hover');
        data['table-success-hover'] = this.getColor('table-success-hover');
        data['table-warning-hover'] = this.getColor('table-warning-hover');
        data['table-danger-hover'] = this.getColor('table-danger-hover');
        data['table-info-hover'] = this.getColor('table-info-hover');
        data['table-light-hover'] = this.getColor('table-light-hover');
        data['table-dark-hover'] = this.getColor('table-dark-hover');

        return data;
      }

      function setDefaults(colors) {
        if(typeof colors == 'undefined') colors = this.defaultsettings;
        if(!colors instanceof Array) return;
        if(colors.length == 0) return;
        for(let param in colors) {
          this.setColor(param, colors[param]);
          this.colorpads.cPrimary.setValue(this.getColor('primary'));
          this.colorpads.cSecondary.setValue(this.getColor('secondary'));
          this.colorpads.cLight.setValue(this.getColor('light'));
          this.colorpads.cDark.setValue(this.getColor('dark'));
          this.colorpads.cSuccess.setValue(this.getColor('success'));
          this.colorpads.cInfo.setValue(this.getColor('info'));
          this.colorpads.cWarning.setValue(this.getColor('warning'));
          this.colorpads.cDanger.setValue(this.getColor('danger'));
        }
      }
      
      function resetData(resettype) {
        let data = {};
        data.resettype = resettype;
        this.sendRequest('reset', data).success(function() {
          loadViewData();
          return true;
        }.bind(this));
      }

      function sendData(savetype) {
        let data = this.getValue();
        data.savetype = savetype;
        this.sendRequest('set', data).success(function() {
          loadViewData();
          return true;
        }.bind(this));
      }

      async function loadTemplates() {
        this.templates.setValue({options: await this.asyncRequest('templates')});
      }

      function changecolormap(evt) {
        let clPrimary = this.colorpads.cPrimary.getValue();
        let clSecondary = this.colorpads.cSecondary.getValue();
        let clSuccess = this.colorpads.cSuccess.getValue();
        let clWarning = this.colorpads.cWarning.getValue();
        let clDanger = this.colorpads.cDanger.getValue();
        let clInfo = this.colorpads.cInfo.getValue();
        let clLight = this.colorpads.cLight.getValue();
        let clDark = this.colorpads.cDark.getValue();

        this.setColor('link', clPrimary.toString());
        this.setColor('primary', clPrimary.toString());
        this.setColor('secondary', clSecondary.toString());
        this.setColor('success', clSuccess.toString());
        this.setColor('warning', clWarning.toString());
        this.setColor('danger', clDanger.toString());
        this.setColor('info', clInfo.toString());
        this.setColor('light', clLight.toString());
        this.setColor('dark', clDark.toString());

        let clPrimaryHover=clPrimary.getClone();
        clPrimaryHover.saturation+=0;
        clPrimaryHover.value-=12;
        let clSecondaryHover=clSecondary.getClone();
        clSecondaryHover.saturation+=0;
        clSecondaryHover.value-=12;
        let clSuccessHover=clSuccess.getClone();
        clSuccessHover.saturation+=0;
        clSuccessHover.value-=12;
        let clWarningHover=clWarning.getClone();
        clWarningHover.saturation+=0;
        clWarningHover.value-=12;
        let clDangerHover=clDanger.getClone();
        clDangerHover.saturation+=0;
        clDangerHover.value-=12;
        let clInfoHover=clInfo.getClone();
        clInfoHover.saturation+=0;
        clInfoHover.value-=12;
        let clLightHover=clLight.getClone();
        clLightHover.saturation+=0;
        clLightHover.value-=12;
        let clDarkHover=clDark.getClone();
        clDarkHover.saturation+=0;
        clDarkHover.value-=12;

        this.setColor('link-hover', clPrimaryHover.toString());
        this.setColor('primary-hover', clPrimaryHover.toString());
        this.setColor('secondary-hover', clSecondaryHover.toString());
        this.setColor('success-hover', clSuccessHover.toString());
        this.setColor('warning-hover', clWarningHover.toString());
        this.setColor('danger-hover', clDangerHover.toString());
        this.setColor('info-hover', clInfoHover.toString());
        this.setColor('light-hover', clLightHover.toString());
        this.setColor('dark-hover', clDarkHover.toString());

        let clPrimaryActive=clPrimary.getClone();
        clPrimaryActive.saturation+=0;
        clPrimaryActive.value-=17;
        let clSecondaryActive=clSecondary.getClone();
        clSecondaryActive.saturation+=0;
        clSecondaryActive.value-=17;
        let clSuccessActive=clSuccess.getClone();
        clSuccessActive.saturation+=0;
        clSuccessActive.value-=17;
        let clWarningActive=clWarning.getClone();
        clWarningActive.saturation+=0;
        clWarningActive.value-=17;
        let clDangerActive=clDanger.getClone();
        clDangerActive.saturation+=0;
        clDangerActive.value-=17;
        let clInfoActive=clInfo.getClone();
        clInfoActive.saturation+=0;
        clInfoActive.value-=17;
        let clLightActive=clLight.getClone();
        clLightActive.saturation+=0;
        clLightActive.value-=17;
        let clDarkActive=clDark.getClone();
        clDarkActive.saturation+=0;
        clDarkActive.value-=17;

        this.setColor('link-active', clPrimaryActive.toString());
        this.setColor('primary-active', clPrimaryActive.toString());
        this.setColor('secondary-active', clSecondaryActive.toString());
        this.setColor('success-active', clSuccessActive.toString());
        this.setColor('warning-active', clWarningActive.toString());
        this.setColor('danger-active', clDangerActive.toString());
        this.setColor('info-active', clInfoActive.toString());
        this.setColor('light-active', clLightActive.toString());
        this.setColor('dark-active', clDarkActive.toString());

        let clPrimaryBorder=clPrimary.getClone();
        clPrimaryBorder.saturation+=0;
        clPrimaryBorder.value-=23;
        let clSecondaryBorder=clSecondary.getClone();
        clSecondaryBorder.saturation+=0;
        clSecondaryBorder.value-=23;
        let clSuccessBorder=clSuccess.getClone();
        clSuccessBorder.saturation+=0;
        clSuccessBorder.value-=23;
        let clWarningBorder=clWarning.getClone();
        clWarningBorder.saturation+=0;
        clWarningBorder.value-=23;
        let clDangerBorder=clDanger.getClone();
        clDangerBorder.saturation+=0;
        clDangerBorder.value-=23;
        let clInfoBorder=clInfo.getClone();
        clInfoBorder.saturation+=0;
        clInfoBorder.value-=23;
        let clLightBorder=clLight.getClone();
        clLightBorder.saturation+=0;
        clLightBorder.value-=23;
        let clDarkBorder=clDark.getClone();
        clDarkBorder.saturation+=0;
        clDarkBorder.value-=23;

        this.setColor('primary-border', clPrimaryBorder.toString());
        this.setColor('secondary-border', clSecondaryBorder.toString());
        this.setColor('success-border', clSuccessBorder.toString());
        this.setColor('warning-border', clWarningBorder.toString());
        this.setColor('danger-border', clDangerBorder.toString());
        this.setColor('info-border', clInfoBorder.toString());
        this.setColor('light-border', clLightBorder.toString());
        this.setColor('dark-border', clDarkBorder.toString());

        let clPrimaryBtn=clPrimary.getClone();
        clPrimaryBtn.saturation+=0;
        clPrimaryBtn.value-=8;
        let clSecondaryBtn=clSecondary.getClone();
        clSecondaryBtn.saturation+=0;
        clSecondaryBtn.value-=8;
        let clSuccessBtn=clSuccess.getClone();
        clSuccessBtn.saturation+=0;
        clSuccessBtn.value-=8;
        let clWarningBtn=clWarning.getClone();
        clWarningBtn.saturation+=0;
        clWarningBtn.value-=8;
        let clDangerBtn=clDanger.getClone();
        clDangerBtn.saturation+=0;
        clDangerBtn.value-=8;
        let clInfoBtn=clInfo.getClone();
        clInfoBtn.saturation+=0;
        clInfoBtn.value-=8;
        let clLightBtn=clLight.getClone();
        clLightBtn.saturation+=0;
        clLightBtn.value-=8;
        let clDarkBtn=clDark.getClone();
        clDarkBtn.saturation+=0;
        clDarkBtn.value-=8;

        this.setColor('primary-btn', clPrimaryBtn.toString());
        this.setColor('secondary-btn', clSecondaryBtn.toString());
        this.setColor('success-btn', clSuccessBtn.toString());
        this.setColor('warning-btn', clWarningBtn.toString());
        this.setColor('danger-btn', clDangerBtn.toString());
        this.setColor('info-btn', clInfoBtn.toString());
        this.setColor('light-btn', clLightBtn.toString());
        this.setColor('dark-btn', clDarkBtn.toString());

        let clPrimaryBtnHover=clPrimary.getClone();
        clPrimaryBtnHover.saturation+=0;
        clPrimaryBtnHover.value-=13;
        let clSecondaryBtnHover=clSecondary.getClone();
        clSecondaryBtnHover.saturation+=0;
        clSecondaryBtnHover.value-=13;
        let clSuccessBtnHover=clSuccess.getClone();
        clSuccessBtnHover.saturation+=0;
        clSuccessBtnHover.value-=13;
        let clWarningBtnHover=clWarning.getClone();
        clWarningBtnHover.saturation+=0;
        clWarningBtnHover.value-=13;
        let clDangerBtnHover=clDanger.getClone();
        clDangerBtnHover.saturation+=0;
        clDangerBtnHover.value-=13;
        let clInfoBtnHover=clInfo.getClone();
        clInfoBtnHover.saturation+=0;
        clInfoBtnHover.value-=13;
        let clLightBtnHover=clLight.getClone();
        clLightBtnHover.saturation+=0;
        clLightBtnHover.value-=13;
        let clDarkBtnHover=clDark.getClone();
        clDarkBtnHover.saturation+=0;
        clDarkBtnHover.value-=13;

        this.setColor('primary-btn-hover', clPrimaryBtnHover.toString());
        this.setColor('secondary-btn-hover', clSecondaryBtnHover.toString());
        this.setColor('success-btn-hover', clSuccessBtnHover.toString());
        this.setColor('warning-btn-hover', clWarningBtnHover.toString());
        this.setColor('danger-btn-hover', clDangerBtnHover.toString());
        this.setColor('info-btn-hover', clInfoBtnHover.toString());
        this.setColor('light-btn-hover', clLightBtnHover.toString());
        this.setColor('dark-btn-hover', clDarkBtnHover.toString());

        let clPrimaryFocus=clPrimary.getClone();
        clPrimaryFocus.saturation-=(100-clPrimaryFocus.saturation)*2/5;
        clPrimaryFocus.value+=(100-clPrimaryFocus.value)*4/5;
        let clSecondaryFocus=clSecondary.getClone();
        clSecondaryFocus.saturation-=(100-clSecondaryFocus.saturation)*2/5;
        clSecondaryFocus.value+=(100-clSecondaryFocus.value)*4/5;
        let clSuccessFocus=clSuccess.getClone();
        clSuccessFocus.saturation-=(100-clSuccessFocus.saturation)*2/5;
        clSuccessFocus.value+=(100-clSuccessFocus.value)*4/5;
        let clWarningFocus=clWarning.getClone();
        clWarningFocus.saturation-=(100-clWarningFocus.saturation)*2/5;
        clWarningFocus.value+=(100-clWarningFocus.value)*4/5;
        let clDangerFocus=clDanger.getClone();
        clDangerFocus.saturation-=(100-clDangerFocus.saturation)*2/5;
        clDangerFocus.value+=(100-clDangerFocus.value)*4/5;
        let clInfoFocus=clInfo.getClone();
        clInfoFocus.saturation-=(100-clInfoFocus.saturation)*2/5;
        clInfoFocus.value+=(100-clInfoFocus.value)*4/5;
        let clLightFocus=clLight.getClone();
        clLightFocus.saturation-=(100-clLightFocus.saturation)*2/5;
        clLightFocus.value+=(100-clLightFocus.value)*4/5;
        let clDarkFocus=clDark.getClone();
        clDarkFocus.saturation-=(100-clDarkFocus.saturation)*2/5;
        clDarkFocus.value+=(100-clDarkFocus.value)*4/5;

        this.setColor('primary-focus', clPrimaryFocus.toString());
        this.setColor('secondary-focus', clSecondaryFocus.toString());
        this.setColor('success-focus', clSuccessFocus.toString());
        this.setColor('warning-focus', clWarningFocus.toString());
        this.setColor('danger-focus', clDangerFocus.toString());
        this.setColor('info-focus', clInfoFocus.toString());
        this.setColor('light-focus', clLightFocus.toString());
        this.setColor('dark-focus', clDarkFocus.toString());

        let clPrimaryShadow=clPrimary.getClone();
        clPrimaryShadow.alpha=0.25;
        let clSecondaryShadow=clSecondary.getClone();
        clSecondaryShadow.alpha=0.25;
        let clSuccessShadow=clSuccess.getClone();
        clSuccessShadow.alpha=0.25;
        let clWarningShadow=clWarning.getClone();
        clWarningShadow.alpha=0.25;
        let clDangerShadow=clDanger.getClone();
        clDangerShadow.alpha=0.25;
        let clInfoShadow=clInfo.getClone();
        clInfoShadow.alpha=0.25;
        let clLightShadow=clLight.getClone();
        clLightShadow.alpha=0.25;
        let clDarkShadow=clDark.getClone();
        clDarkShadow.alpha=0.25;

        this.setColor('shadow-primary', clPrimaryShadow.toString());
        this.setColor('shadow-secondary', clSecondaryShadow.toString());
        this.setColor('shadow-success', clSuccessShadow.toString());
        this.setColor('shadow-warning', clWarningShadow.toString());
        this.setColor('shadow-danger', clDangerShadow.toString());
        this.setColor('shadow-info', clInfoShadow.toString());
        this.setColor('shadow-light', clLightShadow.toString());
        this.setColor('shadow-dark', clDarkShadow.toString());

        let clPrimaryShadowFocus=clPrimary.getClone();
        clPrimaryShadowFocus.alpha=0.5;
        let clSecondaryShadowFocus=clSecondary.getClone();
        clSecondaryShadowFocus.alpha=0.5;
        let clSuccessShadowFocus=clSuccess.getClone();
        clSuccessShadowFocus.alpha=0.5;
        let clWarningShadowFocus=clWarning.getClone();
        clWarningShadowFocus.alpha=0.5;
        let clDangerShadowFocus=clDanger.getClone();
        clDangerShadowFocus.alpha=0.5;
        let clInfoShadowFocus=clInfo.getClone();
        clInfoShadowFocus.alpha=0.5;
        let clLightShadowFocus=clLight.getClone();
        clLightShadowFocus.alpha=0.5;
        let clDarkShadowFocus=clDark.getClone();
        clDarkShadowFocus.alpha=0.5;

        this.setColor('shadow-primary-focus', clPrimaryShadowFocus.toString());
        this.setColor('shadow-secondary-focus', clSecondaryShadowFocus.toString());
        this.setColor('shadow-success-focus', clSuccessShadowFocus.toString());
        this.setColor('shadow-warning-focus', clWarningShadowFocus.toString());
        this.setColor('shadow-danger-focus', clDangerShadowFocus.toString());
        this.setColor('shadow-info-focus', clInfoShadowFocus.toString());
        this.setColor('shadow-light-focus', clLightShadowFocus.toString());
        this.setColor('shadow-dark-focus', clDarkShadowFocus.toString());

        let clPrimaryShadowBtn=clPrimary.getClone();
        clPrimaryShadowBtn.saturation-=15;
        clPrimaryShadowBtn.value+=4;
        clPrimaryShadowBtn.alpha=0.5;
        let clSecondaryShadowBtn=clSecondary.getClone();
        clSecondaryShadowBtn.saturation-=15;
        clSecondaryShadowBtn.value+=4;
        clSecondaryShadowBtn.alpha=0.5;
        let clSuccessShadowBtn=clSuccess.getClone();
        clSuccessShadowBtn.saturation-=15;
        clSuccessShadowBtn.value+=4;
        clSuccessShadowBtn.alpha=0.5;
        let clWarningShadowBtn=clWarning.getClone();
        clWarningShadowBtn.saturation-=15;
        clWarningShadowBtn.value+=4;
        clWarningShadowBtn.alpha=0.5;
        let clDangerShadowBtn=clDanger.getClone();
        clDangerShadowBtn.saturation-=15;
        clDangerShadowBtn.value+=4;
        clDangerShadowBtn.alpha=0.5;
        let clInfoShadowBtn=clInfo.getClone();
        clInfoShadowBtn.saturation-=15;
        clInfoShadowBtn.value+=4;
        clInfoShadowBtn.alpha=0.5;
        let clLightShadowBtn=clLight.getClone();
        clLightShadowBtn.saturation-=15;
        clLightShadowBtn.value+=4;
        clLightShadowBtn.alpha=0.5;
        let clDarkShadowBtn=clDark.getClone();
        clDarkShadowBtn.saturation-=15;
        clDarkShadowBtn.value+=4;
        clDarkShadowBtn.alpha=0.5;

        this.setColor('shadow-primary-btn', clPrimaryShadowBtn.toString());
        this.setColor('shadow-secondary-btn', clSecondaryShadowBtn.toString());
        this.setColor('shadow-success-btn', clSuccessShadowBtn.toString());
        this.setColor('shadow-warning-btn', clWarningShadowBtn.toString());
        this.setColor('shadow-danger-btn', clDangerShadowBtn.toString());
        this.setColor('shadow-info-btn', clInfoShadowBtn.toString());
        this.setColor('shadow-light-btn', clLightShadowBtn.toString());
        this.setColor('shadow-dark-btn', clDarkShadowBtn.toString());

        let clPrimaryAlert=clPrimary.getClone();
        clPrimaryAlert.saturation-=(clPrimaryAlert.saturation)*5/6;
        clPrimaryAlert.value+=(100-clPrimaryAlert.value)*6/7;
        let clSecondaryAlert=clSecondary.getClone();
        clSecondaryAlert.saturation-=(clSecondaryAlert.saturation)*5/6;
        clSecondaryAlert.value+=(100-clSecondaryAlert.value)*6/7;
        let clSuccessAlert=clSuccess.getClone();
        clSuccessAlert.saturation-=(clSuccessAlert.saturation)*5/6;
        clSuccessAlert.value+=(100-clSuccessAlert.value)*6/7;
        let clWarningAlert=clWarning.getClone();
        clWarningAlert.saturation-=(clWarningAlert.saturation)*5/6;
        clWarningAlert.value+=(100-clWarningAlert.value)*6/7;
        let clDangerAlert=clDanger.getClone();
        clDangerAlert.saturation-=(clDangerAlert.saturation)*5/6;
        clDangerAlert.value+=(100-clDangerAlert.value)*6/7;
        let clInfoAlert=clInfo.getClone();
        clInfoAlert.saturation-=(clInfoAlert.saturation)*5/6;
        clInfoAlert.value+=(100-clInfoAlert.value)*6/7;
        let clLightAlert=clLight.getClone();
        clLightAlert.saturation-=(clLightAlert.saturation)*5/6;
        clLightAlert.value+=(100-clLightAlert.value)*6/7;
        let clDarkAlert=clDark.getClone();
        clDarkAlert.saturation-=(clDarkAlert.saturation)*5/6;
        clDarkAlert.value+=(100-clDarkAlert.value)*6/7;

        this.setColor('alert-primary', clPrimaryAlert.toString());
        this.setColor('alert-secondary', clSecondaryAlert.toString());
        this.setColor('alert-success', clSuccessAlert.toString());
        this.setColor('alert-warning', clWarningAlert.toString());
        this.setColor('alert-danger', clDangerAlert.toString());
        this.setColor('alert-info', clInfoAlert.toString());
        this.setColor('alert-light', clLightAlert.toString());
        this.setColor('alert-dark', clDarkAlert.toString());

        let clPrimaryText=clPrimary.getClone();
        clPrimaryText.value-=(clPrimaryText.value)/2;
        let clSecondaryText=clSecondary.getClone();
        clSecondaryText.value-=(clSecondaryText.value)/2;
        let clSuccessText=clSuccess.getClone();
        clSuccessText.value-=(clSuccessText.value)/2;
        let clWarningText=clWarning.getClone();
        clWarningText.value-=(clWarningText.value)/2;
        let clDangerText=clDanger.getClone();
        clDangerText.value-=(clDangerText.value)/2;
        let clInfoText=clInfo.getClone();
        clInfoText.value-=(clInfoText.value)/2;
        let clLightText=clLight.getClone();
        clLightText.value-=(clLightText.value)/2;
        let clDarkText=clDark.getClone();
        clDarkText.value-=(clDarkText.value)/2;

        this.setColor('primary-text', clPrimaryText.toString());
        this.setColor('secondary-text', clSecondaryText.toString());
        this.setColor('success-text', clSuccessText.toString());
        this.setColor('warning-text', clWarningText.toString());
        this.setColor('danger-text', clDangerText.toString());
        this.setColor('info-text', clInfoText.toString());
        this.setColor('light-text', clLightText.toString());
        this.setColor('dark-text', clDarkText.toString());

        let clPrimaryLinkText=clPrimary.getClone();
        clPrimaryLinkText.value-=(clPrimaryLinkText.value)*4/6;
        let clSecondaryLinkText=clSecondary.getClone();
        clSecondaryLinkText.value-=(clSecondaryLinkText.value)*4/6;
        let clSuccessLinkText=clSuccess.getClone();
        clSuccessLinkText.value-=(clSuccessLinkText.value)*4/6;
        let clWarningLinkText=clWarning.getClone();
        clWarningLinkText.value-=(clWarningLinkText.value)*4/6;
        let clDangerLinkText=clDanger.getClone();
        clDangerLinkText.value-=(clDangerLinkText.value)*4/6;
        let clInfoLinkText=clInfo.getClone();
        clInfoLinkText.value-=(clInfoLinkText.value)*4/6;
        let clLightLinkText=clLight.getClone();
        clLightLinkText.value-=(clLightLinkText.value)*4/6;
        let clDarkLinkText=clDark.getClone();
        clDarkLinkText.value-=(clDarkLinkText.value)*4/6;

        this.setColor('primary-link-text', clPrimaryLinkText.toString());
        this.setColor('secondary-link-text', clSecondaryLinkText.toString());
        this.setColor('success-link-text', clSuccessLinkText.toString());
        this.setColor('warning-link-text', clWarningLinkText.toString());
        this.setColor('danger-link-text', clDangerLinkText.toString());
        this.setColor('info-link-text', clInfoLinkText.toString());
        this.setColor('light-link-text', clLightLinkText.toString());
        this.setColor('dark-link-text', clDarkLinkText.toString());

        let clPrimaryHoverText=clPrimary.getClone();
        clPrimaryHoverText.value-=(clPrimaryHoverText.value)/5;
        let clSecondaryHoverText=clSecondary.getClone();
        clSecondaryHoverText.value-=(clSecondaryHoverText.value)/5;
        let clSuccessHoverText=clSuccess.getClone();
        clSuccessHoverText.value-=(clSuccessHoverText.value)/5;
        let clWarningHoverText=clWarning.getClone();
        clWarningHoverText.value-=(clWarningHoverText.value)/5;
        let clDangerHoverText=clDanger.getClone();
        clDangerHoverText.value-=(clDangerHoverText.value)/5;
        let clInfoHoverText=clInfo.getClone();
        clInfoHoverText.value-=(clInfoHoverText.value)/5;
        let clLightHoverText=clLight.getClone();
        clLightHoverText.value-=(clLightHoverText.value)/5;
        let clDarkHoverText=clDark.getClone();
        clDarkHoverText.value-=(clDarkHoverText.value)/5;

        this.setColor('primary-hover-text', clPrimaryHoverText.toString());
        this.setColor('secondary-hover-text', clSecondaryHoverText.toString());
        this.setColor('success-hover-text', clSuccessHoverText.toString());
        this.setColor('warning-hover-text', clWarningHoverText.toString());
        this.setColor('danger-hover-text', clDangerHoverText.toString());
        this.setColor('info-hover-text', clInfoHoverText.toString());
        this.setColor('light-hover-text', clLightHoverText.toString());
        this.setColor('dark-hover-text', clDarkHoverText.toString());

        let clPrimaryTooltip=clPrimary.getClone();
        clPrimaryTooltip.alpha=0.9;
        let clSecondaryTooltip=clSecondary.getClone();
        clSecondaryTooltip.alpha=0.9;
        let clSuccessTooltip=clSuccess.getClone();
        clSuccessTooltip.alpha=0.9;
        let clWarningTooltip=clWarning.getClone();
        clWarningTooltip.alpha=0.9;
        let clDangerTooltip=clDanger.getClone();
        clDangerTooltip.alpha=0.9;
        let clInfoTooltip=clInfo.getClone();
        clInfoTooltip.alpha=0.9;
        let clLightTooltip=clLight.getClone();
        clLightTooltip.alpha=0.9;
        let clDarkTooltip=clDark.getClone();
        clDarkTooltip.alpha=0.9;

        this.setColor('tooltip-primary', clPrimaryTooltip.toString());
        this.setColor('tooltip-secondary', clSecondaryTooltip.toString());
        this.setColor('tooltip-success', clSuccessTooltip.toString());
        this.setColor('tooltip-warning', clWarningTooltip.toString());
        this.setColor('tooltip-danger', clDangerTooltip.toString());
        this.setColor('tooltip-info', clInfoTooltip.toString());
        this.setColor('tooltip-light', clLightTooltip.toString());
        this.setColor('tooltip-dark', clDarkTooltip.toString());

        let clPrimaryTableCell=clPrimary.getClone();
        clPrimaryTableCell.saturation-=(clPrimaryTableCell.saturation)*5/7;
        clPrimaryTableCell.value+=(100-clPrimaryTableCell.value)*6/7;
        let clSecondaryTableCell=clSecondary.getClone();
        clSecondaryTableCell.saturation-=(clSecondaryTableCell.saturation)*5/7;
        clSecondaryTableCell.value+=(100-clSecondaryTableCell.value)*6/7;
        let clSuccessTableCell=clSuccess.getClone();
        clSuccessTableCell.saturation-=(clSuccessTableCell.saturation)*5/7;
        clSuccessTableCell.value+=(100-clSuccessTableCell.value)*6/7;
        let clWarningTableCell=clWarning.getClone();
        clWarningTableCell.saturation-=(clWarningTableCell.saturation)*5/7;
        clWarningTableCell.value+=(100-clWarningTableCell.value)*6/7;
        let clDangerTableCell=clDanger.getClone();
        clDangerTableCell.saturation-=(clDangerTableCell.saturation)*5/7;
        clDangerTableCell.value+=(100-clDangerTableCell.value)*6/7;
        let clInfoTableCell=clInfo.getClone();
        clInfoTableCell.saturation-=(clInfoTableCell.saturation)*5/7;
        clInfoTableCell.value+=(100-clInfoTableCell.value)*6/7;
        let clLightTableCell=clLight.getClone();
        clLightTableCell.saturation-=(clLightTableCell.saturation)*5/7;
        clLightTableCell.value+=(100-clLightTableCell.value)*6/7;
        let clDarkTableCell=clDark.getClone();
        clDarkTableCell.saturation-=(clDarkTableCell.saturation)*5/7;
        clDarkTableCell.value+=(100-clDarkTableCell.value)*6/7;

        this.setColor('table-primary-cell', clPrimaryTableCell.toString());
        this.setColor('table-secondary-cell', clSecondaryTableCell.toString());
        this.setColor('table-success-cell', clSuccessTableCell.toString());
        this.setColor('table-warning-cell', clWarningTableCell.toString());
        this.setColor('table-danger-cell', clDangerTableCell.toString());
        this.setColor('table-info-cell', clInfoTableCell.toString());
        this.setColor('table-light-cell', clLightTableCell.toString());
        this.setColor('table-dark-cell', clDarkTableCell.toString());

        let clPrimaryTableHead=clPrimary.getClone();
        clPrimaryTableHead.saturation-=(clPrimaryTableHead.saturation)*5/9;
        clPrimaryTableHead.value+=(100-clPrimaryTableHead.value)/2;
        let clSecondaryTableHead=clSecondary.getClone();
        clSecondaryTableHead.saturation-=(clSecondaryTableHead.saturation)*5/9;
        clSecondaryTableHead.value+=(100-clSecondaryTableHead.value)/2;
        let clSuccessTableHead=clSuccess.getClone();
        clSuccessTableHead.saturation-=(clSuccessTableHead.saturation)*5/9;
        clSuccessTableHead.value+=(100-clSuccessTableHead.value)/2;
        let clWarningTableHead=clWarning.getClone();
        clWarningTableHead.saturation-=(clWarningTableHead.saturation)*5/9;
        clWarningTableHead.value+=(100-clWarningTableHead.value)/2;
        let clDangerTableHead=clDanger.getClone();
        clDangerTableHead.saturation-=(clDangerTableHead.saturation)*5/9;
        clDangerTableHead.value+=(100-clDangerTableHead.value)/2;
        let clInfoTableHead=clInfo.getClone();
        clInfoTableHead.saturation-=(clInfoTableHead.saturation)*5/9;
        clInfoTableHead.value+=(100-clInfoTableHead.value)/2;
        let clLightTableHead=clLight.getClone();
        clLightTableHead.saturation-=(clLightTableHead.saturation)*5/9;
        clLightTableHead.value+=(100-clLightTableHead.value)/2;
        let clDarkTableHead=clDark.getClone();
        clDarkTableHead.saturation-=(clDarkTableHead.saturation)*5/9;
        clDarkTableHead.value+=(100-clDarkTableHead.value)/2;

        this.setColor('table-primary-head', clPrimaryTableHead.toString());
        this.setColor('table-secondary-head', clSecondaryTableHead.toString());
        this.setColor('table-success-head', clSuccessTableHead.toString());
        this.setColor('table-warning-head', clWarningTableHead.toString());
        this.setColor('table-danger-head', clDangerTableHead.toString());
        this.setColor('table-info-head', clInfoTableHead.toString());
        this.setColor('table-light-head', clLightTableHead.toString());
        this.setColor('table-dark-head', clDarkTableHead.toString());

        let clPrimaryTableHover=clPrimary.getClone();
        clPrimaryTableHover.saturation-=(clPrimaryTableHover.saturation)*5/8;
        clPrimaryTableHover.value+=(100-clPrimaryTableHover.value)*6/8;
        let clSecondaryTableHover=clSecondary.getClone();
        clSecondaryTableHover.saturation-=(clSecondaryTableHover.saturation)*5/8;
        clSecondaryTableHover.value+=(100-clSecondaryTableHover.value)*6/8;
        let clSuccessTableHover=clSuccess.getClone();
        clSuccessTableHover.saturation-=(clSuccessTableHover.saturation)*5/8;
        clSuccessTableHover.value+=(100-clSuccessTableHover.value)*6/8;
        let clWarningTableHover=clWarning.getClone();
        clWarningTableHover.saturation-=(clWarningTableHover.saturation)*5/8;
        clWarningTableHover.value+=(100-clWarningTableHover.value)*6/8;
        let clDangerTableHover=clDanger.getClone();
        clDangerTableHover.saturation-=(clDangerTableHover.saturation)*5/8;
        clDangerTableHover.value+=(100-clDangerTableHover.value)*6/8;
        let clInfoTableHover=clInfo.getClone();
        clInfoTableHover.saturation-=(clInfoTableHover.saturation)*5/8;
        clInfoTableHover.value+=(100-clInfoTableHover.value)*6/8;
        let clLightTableHover=clLight.getClone();
        clLightTableHover.saturation-=(clLightTableHover.saturation)*5/8;
        clLightTableHover.value+=(100-clLightTableHover.value)*6/8;
        let clDarkTableHover=clDark.getClone();
        clDarkTableHover.saturation-=(clDarkTableHover.saturation)*5/8;
        clDarkTableHover.value+=(100-clDarkTableHover.value)*6/8;

        this.setColor('table-primary-hover', clPrimaryTableHover.toString());
        this.setColor('table-secondary-hover', clSecondaryTableHover.toString());
        this.setColor('table-success-hover', clSuccessTableHover.toString());
        this.setColor('table-warning-hover', clWarningTableHover.toString());
        this.setColor('table-danger-hover', clDangerTableHover.toString());
        this.setColor('table-info-hover', clInfoTableHover.toString());
        this.setColor('table-light-hover', clLightTableHover.toString());
        this.setColor('table-dark-hover', clDarkTableHover.toString());
      }

    </script>
    <?php
}

}

?>