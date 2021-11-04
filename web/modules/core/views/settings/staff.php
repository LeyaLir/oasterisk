<?php

namespace core;

class StaffSettingsView extends \view\Collection {

  public static function getLocation() {
    return 'settings/staff';
  }

  public static function getViewLocation() {
    return 'staff';
  }

  public static function getAPI() {
    return 'staff';
  }

  public static function getMenu() {
    return (object) array('name' => 'Сотрудники', 'prio' => 3, 'icon' => 'oi oi-person');
  }

  public static function check() {
    $result = true;
    $result &= self::checkLicense('oasterisk-core');
    $result &= self::checkPriv('settings_reader');
    return $result;
  }

  public function implementation() {
    ?>
      <script>
      async function init(parent, data) {
        let obj = null;
        let sect = null;
        let row = null;
        let col = null;
        this.card = null;
        let section = null;

        if(typeof data == 'undefined') data = {};
        this.group_id=(typeof data.id != undefined)?data.id:'';
        this.contact_id = null;
        this.defaulttype = '';

        this.newcontacthandlers = [];
        this.savecontacthandlers = [];

        this.contactdialog = new widgets.dialog(dialogcontent, null, _('Редактирование контакта'));

        let contact, columns, domains;
        [contact, columns, domains] = await Promise.all([require('staff/contact', this.contactdialog), asyncRequest('columns'), asyncRequest('domains')]);

        this.contact = contact;

        this.collist = columns;

        this.allcollist = [];
        
        for(let i in this.collist) {
          if(typeof this.collist[i].module != 'undefined') {
            this.allcollist.push({id: this.collist[i].id, title: this.collist[i].module+': '+this.collist[i].title});
          } else {
            this.allcollist.push({id: this.collist[i].id, title: this.collist[i].title});
          }
        }
        
        this.headcolumnsdialog = new widgets.dialog(dialogcontent, null, _('Отображаемые столбцы списка контактов'));

        this.headcolumnsdialog.list = new widgets.list(this.headcolumnsdialog, {id: 'columns', expand: true, checkbox: true, options: this.allcollist, value: this.collist});

        this.headcolumnsdialog.onSave = this.columnsSave;

        this.title = new widgets.input(parent, {id: 'title', expand: true},
            _("Группа контактов"));
        this.domain = new widgets.select(parent, {id: 'domain', options: domains},
        _("Домен"), _("Задает домен, которому принадлежат контакты"));

        this.addcontactbtn = new widgets.button(this.title.inputdiv, {id: 'addcontactbtn', class: 'success', icon: 'oi oi-plus'}, 
            _("Добавить контакт"));
        this.addcontactbtn.node.classList.add('ml-md-3')
        this.addcontactbtn.onClick = this.addContact;
        this.newfile = new widgets.file(parent, {accept: 'application/json'});
        this.newfile.hide();
        this.importbtn = new widgets.button(this.title.inputdiv, {id: 'importbtn', class: 'warning', icon: 'oi oi-data-transfer-upload'}, 
            _("Импорт"));
        this.importbtn.node.classList.add('ml-md-3')
        this.importbtn.hide();
        this.importbtn.onClick = function() {
          this.newfile.enable();
          this.newfile.input.click();
          this.newfile.onChange = function(sender) {
            if(!sender.getValue() == '') {
              importContact(this.importbtn, sender.getValue());
            }
          }
        }.bind(this);
        this.exportbtn = new widgets.button(this.title.inputdiv, {id: 'exportbtn', class: 'success', icon: 'oi oi-data-transfer-download'}, 
            _("Экспорт"));
        this.exportbtn.node.classList.add('ml-md-3')
        this.exportbtn.onClick = this.exportContact;
        this.exportbtn.hide();

        this.contactstable = new widgets.table(parent, {id: 'contacts', expand: true, sorted: true, value: []});

        this.updateHead();

        this.newcontacthandlers.push(function() {
          this.sendRequest('newid', {group: this.group_id}).success(function(data) {
            this.contactdialog.setValue({id: data});
          }.bind(this));
          this.contactdialog.setValue({id: 1, name: '', title: '', actions: {applications: this.applications, users: this.users, value: []}});
        }.bind(this));
        this.onAdd = this.addContactGroup;
        this.onRemove = this.removeContactGroup;
      }

      function setValue(data) {
        if((typeof data.id != 'undefined')&&(data.id.indexOf('@')==-1)) {
          this.importbtn.show();
          this.exportbtn.show();
        } else {
          this.importbtn.hide();
          this.exportbtn.hide();
        }
        this.parent.setValue(data);
      }

      function sortIdColumn(a, b) {
        let as = a.split('@');
        let bs = b.split('@');
        if(typeof as[1] == 'undefined') as[1] = '!undefined';
        if(typeof bs[1] == 'undefined') bs[1] = '!undefined';
        if(as[1].indexOf['[']) as[1] = as[1].split('[')[1].split(']')[0];
        if(bs[1].indexOf['[']) bs[1] = bs[1].split('[')[1].split(']')[0];
        let res = as[1].localeCompare(bs[1], [], {numeric: true});
        if(res!=0) {
          return res;
        } else {
          return as[0].localeCompare(bs[0], [], {numeric: true});
        }
      }

      function columnsSave(sender) {
        this.sendRequest('columns', {columns: sender.list.getValue()}).success((data) => {
          this.sendRequest('columns').success((data) => {
            this.collist = data;
            this.updateHead();
          });
          return false;
        });
        return true;
      }

      function updateHead() {
        let head = {id: _('Телефон')};
        for(let i in this.collist) {
          if(this.collist[i].checked) {
            head[this.collist[i].id] = _(this.collist[i].title);
          }
        }
        head.remove = ' ';
        head.edit = '';
        this.contactstable.setValue({head: head});
        for(let i in this.collist) {
          if(this.collist[i].checked) {
            if(typeof this.collist[i].description != 'undefined') this.contactstable.setHeadHint(this.collist[i].id, _(this.collist[i].description));
            if(this.collist[i].id.indexOf('.')!=-1) {
              this.contactstable.setCellFilter(this.collist[i].id, this.cellSubnameFilter);
            }
          }
        }
        this.contactstable.setHeadWidth('remove', '1px');
        this.contactstable.setCellControl('remove', {class: 'button', initval: {class: 'danger', icon: 'oi oi-trash', onClick: this.removeContact}, title: '', novalue: true});
        this.contactstable.setCellControl('edit', {class: 'button', initval: {icon: 'oi oi-pencil', onClick: this.editClick}, title: '', novalue: true});
        this.contactstable.setCellFilter('id', this.cellIdFilter);
        this.contactstable.setCellSortFunc('id', this.sortIdColumn);
        let edithead = this.contactstable.getHeadCell('remove');
        edithead.settings=document.createElement('span');
        edithead.settings.className='oi oi-cog ml-2 text-primary';
        edithead.settings.style.opacity = '30%';
        edithead.settings.style.transition = 'opacity 0.5s';
        edithead.settings.onmouseenter = () => {
          edithead.settings.style.opacity = '100%';
        };
        edithead.settings.onmouseleave = () => {
          edithead.settings.style.opacity = '30%';
        };
        edithead.settings.onclick = this.headDialogShow;
        edithead.insertAdjacentElement('beforeend', edithead.settings);
      }

      function headDialogShow() {
        this.headcolumnsdialog.show();
      }

      function editClick(e) {
        this.contact.setValue(e.rowdata);
        this.contactdialog.show();
      }

      function removeContact(e) {
        showdialog(_('Удаление контакта'),_('Вы уверены что хотите удалить контакт <b>{0}</b>?').format(e.rowdata.name),"warning",['Yes', 'No'],function(a) {
          if(a=='Yes') {
            let data = {};
            data.group = this.group_id;
            data.id = e.rowdata.id;
            this.sendRequest('remove', data, 'rest/staff/contact').success(function(data) {
              this.contact_id='';
              this.loadContacts(this.group_id);
            }.bind(this));
          }
        }.bind(this));
      }

      function addContactGroup() {
        setCurrentID('');
        this.contact_id='';
        let tpl_data={id: 'new-group', title: _('Новый список контактов'), contacts: {value: [], clean: true}};

        this.card.setValue(tpl_data);
        this.addcontactbtn.hide();
        rootcontent.enable();
        rootcontent.show();
        sidebar_apply(saveEntry);
      }

      function removeContactGroup() {
        showdialog(_('Удаление адресной книги'),_('Вы уверены что действительно хотите удалить адресную книгу?'),"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            let data = {};
            data.id = this.group_id;
            this.sendRequest('remove', data).success(function(data) {
              this.group_id='';
              this.loadContactGroups();
            }.bind(this));
          }
        }.bind(this));
      }

      function sendContactGroup() {
        let proceed = false;
        let data = this.card.getValue()
        data.orig_id = this.group_id;
        delete data.contacts;
        if(data.id=='') {
          showalert('warning',_('Не задан идентификатор адресной книги'));
          return false;
        }
        if((data.orig_id!='')&&(data.id!=data.orig_id)) {
          showdialog(_('Идентификатор адресной книги изменен'),_('Выберите действие с адресной книгой:'),"warning",['Rename','Copy', 'Cancel'],function(e) {
            if(e=='Rename') {
              proceed=true;
            }
            if(e=='Copy') {
              proceed=true;
              data.copy = data.orig_id;
              data.orig_id = '';
              proceed=true;
              this.group_id='';
            }
            if(proceed) {
              this.sendRequest('set', data).success(function() {
                this.group_id = data.group;
                this.parent.btn.node.classList.remove('btn-danger');
              });
            }
            this.parent.btn.node.classList.add('btn-secondary');
          });
        }
        return true;
      }

      function cellSubnameFilter(value, rowdata, field) {
        let fields = field.split('.');
        value = rowdata;
        for(let i in fields) {
          if(typeof value[fields[i]] == 'undefined') {
            value = null;
            break;
          }
          value = value[fields[i]];
        }
        if(!value) return _('Не задан');
        return value;
      }

      function cellIdFilter(value, rowdata, field) {
        let number = value.split('@');
        if(typeof rowdata.group_title != 'undefined') {
          return number[0]+'@['+rowdata.group_title+']';
        }
        return number[0];
      }

      function importContact(sender, data) {
        this.sendRequest('import', {action: 'import', file: data}).success(function() {
          this.loadContactGroups();
        }.bind(this));
      }

      function exportContact(sender) {
        sendSingleRequest('export').success(function() {
          window.location = '?json=export';
        });
      }
 
    </script>
    <?php
  }

}

?>
