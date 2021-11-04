<?php

namespace core;

class GrammarSettings extends \view\Collection {
  
  public static function getLocation() {
    return 'settings/grammars';
  }

  public static function getAPI() {
    return 'grammars';
  }

  public static function getViewLocation() {
    return 'grammars';
  }

  public static function getMenu() {
    return (object) array('name' => 'Грамматики', 'prio' => 4, 'icon' => 'oi oi-spreadsheet');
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
        
        this.title = new widgets.input(parent, {id: 'title', expand: true}, "Имя");
        this.newfile = new widgets.file(parent, {accept: 'application/jsgf'});
        this.newfile.hide();
        this.importbtn = new widgets.button(this.title.inputdiv, {id: 'importbtn', class: 'warning', icon: 'oi oi-data-transfer-upload'}, "Импорт");
        this.importbtn.node.classList.add('ml-md-3')
        this.importbtn.onClick = () => {
          this.newfile.enable();
          this.newfile.input.click();
          this.newfile.onChange = (sender) => {
            if(!sender.getValue() == '') {
              this.importGrammar(this.importbtn, sender.getValue());
            }
          }
        }
        this.exportbtn = new widgets.button(this.title.inputdiv, {id: 'exportbtn', class: 'success', icon: 'oi oi-data-transfer-download'}, "Экспорт");
        this.exportbtn.node.classList.add('ml-md-3')
        this.exportbtn.onClick = this.exportGrammar;
        //this.id = new widgets.input(parent, {id: 'id'}, "Внутренний идентификатор грамматики");
        this.grams = new widgets.keyvaluelist(parent, {id: 'grams', keypattern: '[a-z0-9]*', valuefilter: this.valuefilter, value: [], multiple: true, expand: true}, _("Грамматики"));  

        this.onAdd = this.addgrammar;
        this.onRemove = this.removegrammar;
      }

      function setValue(data) {
        super.setValue(data);
        if(data.readonly) this.parent.disable(); else this.parent.enable();
      }

      function getValue() {
        let result = this.parent.getValue();
        result.id = this.id;
        return result;
      }

      function addgrammar() {
        this.setValue({id: null, title: _('Новая грамматика'), grams: []});
        setCurrentID(null);
      };

      async function removegrammar() {
        let modalresult = await showdialog('Удаление грамматики','Вы уверены что действительно хотите удалить эту грамматику?',"error",['Yes','No']);
        if(modalresult=='Yes') {
          this.remove();
        }
      }

      async function importGrammar(sender, data) {
        await this.asyncRequest('import', {id: this.data.id, file: data});
        this.load(this.data.id);
      }
      
      function exportGrammar(sender) {
        window.location = '/rest/grammars?json=export&id='+this.id;
      }

      function valuefilter(sender, value) {       
        let arr = [...value.matchAll('(\\[[^\\(\\]]*\\]|\\([^\\(\\]]*\\)|[^\\[\\(]+)+')];
        if(arr.length==0) return true;
        return arr[0][0]==value;
      }

      </script>
    <?php
  }

}

?>