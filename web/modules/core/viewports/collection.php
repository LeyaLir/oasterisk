<?php

namespace core;

class CollectionViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'collection';
  }

  public static function getAPI(){
    return 'collection';
  }

  public function implementation() {
    ?>
      <script>
      async function init(parent, data) {

        if(typeof data == 'undefined') data = {modalview: ''};
        
        this.collectiondialog = new widgets.dialog(dialogcontent, {expand: true}, _('Редактирование'));

        this.modalview = await require(data.modalview, this.collectiondialog);

        this.modalview.onUpdate = this.updateList;

        this.collectiondialog.onSave = sender => {
          this.modalview.save();
        }
    
        this.collist = [{id: 'id', title: 'Идентификтор', checked: false, disabled: false}, {id: 'title', title: 'Наименование', checked: true, disabled: true}];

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

        this.collectiontable = new widgets.table(parent, {id: 'collection', expand: true, sorted: true, value: []});

        this.updateHead();

        this.addbutton = new widgets.button(parent, {id: 'addbtn', float: true, class: 'success', icon: 'plus'}, '');
        this.addbutton.onClick = this.addCollectionElement;
      }

      function setValue(data) {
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
        // this.sendRequest('columns', {columns: sender.list.getValue()}).success((data) => {
        //   this.sendRequest('columns').success((data) => {
        //     this.collist = data;
        //     this.updateHead();
        //   });
        //   return false;
        // });
        let data = sender.list.getValue();
        for(let i in this.collist) {
          if(!this.collist.disabled) {
            this.collist.checked = (data.indexOf(this.collist.id)!=-1);
          }
        }
        this.updateHead();
        return true;
      }

      function updateHead() {
        let head = {};
        for(let i in this.collist) {
          if(this.collist[i].checked) {
            head[this.collist[i].id] = _(this.collist[i].title);
          }
        }
        head.remove = ' ';
        head.edit = '';
        this.collectiontable.setValue({head: head});
        for(let i in this.collist) {
          if(this.collist[i].checked) {
            if(typeof this.collist[i].description != 'undefined') this.collectionstable.setHeadHint(this.collist[i].id, _(this.collist[i].description));
            if(this.collist[i].id.indexOf('.')!=-1) {
              this.collectiontable.setCellFilter(this.collist[i].id, this.cellSubnameFilter);
            }
          }
        }
        this.collectiontable.setHeadWidth('remove', '1px');
        this.collectiontable.setCellControl('remove', {class: 'button', initval: {class: 'danger', icon: 'oi oi-trash', onClick: this.removeCollectionElement}, title: '', novalue: true});
        this.collectiontable.setCellControl('edit', {class: 'button', initval: {icon: 'oi oi-pencil', onClick: this.editClick}, title: '', novalue: true});
        this.collectiontable.setCellFilter('id', this.cellIdFilter);
        this.collectiontable.setCellSortFunc('id', this.sortIdColumn);
        let edithead = this.collectiontable.getHeadCell('remove');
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
        if(this.modalview.load(e.rowdata.id)) this.collectiondialog.show();
      }

      async function updateList(sender) {
        this.collectiontable.setValue({value: await this.modalview.getItems()});
      }

      function removeCollectionElement(e) {
        this.modalview.remove(e.rowdata.id);
      }

      function addCollectionElement() {
        if(this.modalview.add()) this.collectiondialog.show();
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

      function send() {

      }

      function load() {
        this.updateList();
      }

    </script>
    <?php
  }

}

?>
