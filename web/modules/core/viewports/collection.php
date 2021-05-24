<?php

namespace core;

class CollectionViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'collection';
  }

  public function implementation() {
    ?>
      <script>
      async function init(parent, data) {

        if(!isSet(data)) data = {modalview: ''};
       
        this.collectionlist = new widgets.section(parent);
        this.collectionlist.itemsalign = {xs: 12};
        this.collectionlist.paper = true;
        this.collectionlist.selfalign = {xs: 12, sm: 6, md: 5, lg: 3};
        this.collectionlist.hidesteps = {smDown: true};

        this.paperlist = new widgets.list(this.collectionlist, {id: 'collection', options: []});
        this.paperlist.onRemove = (sender, item) => {
          this.modalview.remove(item.id);
          this.collectionitem.render();
        }
        this.paperlist.onChange = () => {
          this.list.setValue(this.paperlist.value);
          this.modalview.load(this.paperlist.value);
        }

        this.list = new widgets.list(parent, {id: 'collection', options: []});
        this.list.hidesteps = {smUp: true};
        this.list.onRemove = (sender, item) => {
          this.modalview.remove(item.id);
          this.collectionitem.render();
        }
        this.list.onChange = () => {
          this.paperlist.setValue(this.list.value);
          this.modalview.load(this.list.value);
        }

        this.collectionitem = new widgets.section(parent);
        this.collectionitem.setLabel = (label) => {
          this.parent.setLabel(label);
        }
        this.collectionitem.setApply = (func) => {
          if(this.list.value != null) {
            this.parent.setApply(func?this.send:null);
          } else {
            this.parent.setApply(null);
          }
        }
        this.collectionitem.setAppend = (func) => {
          this.parent.setAppend(func?this.add:null);
        }
        this.collectionitem.setReset = (func) => {
          this.parent.setReset(func?this.reset:null);
        }
        this.dummyitem = new widgets.section(parent);
        this.dummyitem.selfalign = {xs: 12, sm: 6, md: 7, lg: 9};
        this.dummyitem.hidesteps = {smDown: true};
        this.collectionitem.selfalign = {xs: 12, sm: 6, md: 7, lg: 9};
        this.collectionitem.itemsalign = {xs: 12, lg: 6};
        this.collectionitem.hide();
        this.modalview = await require(data.modalview, this.collectionitem);
        if(this.modalview.hasAdd && this.modalview.showAdd) {
          this.parent.setAppend(this.modalview.add);
        } else {
          this.parent.setAppend(null);
        }
        this.modalview.onRefreshActions = () => {
          this.parent.renderLock();
          this.parent.setElement(this.list.value?this.list.options[this.list.options.indexOfId(this.list.value)].title:'');
          if(this.list.value == null) {
            this.collectionitem.hide();
            this.list.hidesteps = {smUp: true};
            this.dummyitem.show();
          } else {
            this.collectionlist.hidesteps = {smDown: true};
            this.dummyitem.hide();
            this.list.hidesteps = {only: ['xs', 'sm', 'md', 'lg', 'xl']};
            this.collectionitem.show();
          }
          if(this.modalview.hasAdd && this.modalview.showAdd) {
            this.parent.setAppend(this.add);
          } else {
            this.parent.setAppend(null);
          }
          if((this.list.value !== null) && this.modalview.hasSave && this.modalview.showSave) {
            this.parent.setApply(this.send);
          } else {
            this.parent.setApply(null);
          }
          this.parent.renderUnlock();
          this.parent.render();
        }
        parent.onReturn = () => {
          this.list.value = null;
          this.paperlist.value = null;
          this.modalview.onRefreshActions(this.modalview);
        }
      }

      function setValue(data) {
        if(!isSet(data)) data = {};
        if(isSet(data.data)) {
          this.modalview.setValue(data.data);
        }
      }

      async function updateList(sender) {
        let options = await this.modalview.getItems();
        this.list.setValue({options: options});
        this.paperlist.setValue({options: options});
        if((this.list.value == null)&&(this.list.options.length>0)) {
          this.list.setValue(this.list.options[0].id);
          this.paperlist.setValue(this.list.options[0].id);
          this.list.onChange(this.list);
        }
      }

      function send() {
        this.modalview.send();
      }

      function add() {
        this.modalview.add();
      }

      function reset() {
        this.modalview.reset();
      }

      function load() {
        this.updateList();
      }

    </script>
    <?php
  }

}

?>
