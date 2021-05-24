<?php

namespace core;

class IVRSettings extends \view\Collection {

  public static function getLocation() {
    return 'settings/ivr';
  }

  public static function getAPI() {
    return 'ivr';
  }

  public static function getViewLocation() {
    return 'ivr';
  }

  public static function getMenu() {
    return (object) array('name' => 'Сценарий', 'prio' => 7, 'icon' => 'oi oi-script');
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {
        this.title = new widgets.input(parent, {id: 'title', expand: true}, "Наименование сценария");

        this.actiondialog = new widgets.dialog(dialogcontent, null, _('Редактирование действия'));
        this.actiondialog.onSave = this.saveAction;
        await require('ivr/action', this.actiondialog);

        this.addactionbtn = new widgets.button(parent, {id: 'addactionbtn', class: 'success', icon: 'oi oi-plus'}, "Добавить действие");
        this.addactionbtn.node.classList.add('ml-md-3')
        this.addactionbtn.onClick = this.addAction;

        this.actionstable = new widgets.table(parent, {id: 'actions', expand: true, sorted: true, head: {name: _('Наименование'), remove: ' ', edit: ''}, expand: true, value: [], clean: true},"Панель набора действий");
        this.actionstable.setHeadWidth('remove', '1px');
        this.actionstable.setHeadWidth('edit', '1px');
        this.actionstable.setCellControl('remove', {class: 'button', initval: {class: 'danger', icon: 'oi oi-trash', onClick: this.removeAction}, title: '', novalue: true});
        this.actionstable.setCellControl('edit', {class: 'button', initval: {icon: 'oi oi-pencil', onClick: this.editAction}, title: '', novalue: true});

        this.onAdd = this.newIVR;
      }

      function saveAction() {
        let data = this.actiondialog.view.getValue();
        data.id = this.id;
        sendSubject('rest/ivr/action', this.actiondialog.view.id, data).success((data) => {
          this.actiondialog.hide();
        });
      }

      function removeAction(e) {
        let data = this.actiondialog.view.getValue();
        data.id = this.id;
        removeSubject('rest/ivr/action', e.rowdata.id);
      }

      function newIVR(sender) {
        this.setValue({id: null, name: _('Новый сценарий'), actions: []});
        rootcontent.enable();
        rootcontent.show();
        sidebar_apply(saveEntry);
        setCurrentID(null);
      }

      function addAction(sender) {
        this.actiondialog.view.setValue({id: this.id, id: null});
        this.actiondialog.show();
      };

      function editAction(e) {
        this.actiondialog.view.setValue({id: this.id, id: e.rowdata.id});
        this.actiondialog.show();
      }

      

    </script>
    <?php
  }

}

?>