<?php

namespace core;

class SoundsAllSettingsView extends \view\View {

  public static function getLocation() {
    return 'settings/sound/all';
  }

  public static function getAPI() {
    return 'sound';
  }

  public static function getViewLocation() {
    return 'sound/all';
  }

  public static function getMenu() {
    return (object) array('name' => 'Общие записи', 'prio' => 2, 'icon' => 'oi oi-globe');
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

        this.audiocontext = new AudioContext();
        this.languages = await this.asyncRequest('languages');  
        this.lastlanguage = localStorage.getItem('lastlanguage');
        if(!this.lastlanguage) this.lastlanguage = this.languages[0].id;
        this.formats = await this.asyncRequest('formats');
        this.lastformat = localStorage.getItem('lastformat');
        if(!this.lastformat) this.lastformat = this.formats[0].id;      
        
        this.files = new widgets.tree(rootcontent, {id: 'filelist', options: await this.asyncRequest('menuItems'), height: '300px'}, "Содержимое директории");

        this.lang = new widgets.select(rootcontent, {id: 'language', value: [], inline: true}, "Язык");
        this.lang.onChange = this.languageSelect;
        this.format = new widgets.select(rootcontent, {id: 'format', value: [], inline: true}, "Формат");
        this.format.onChange = this.formatSelect;

        this.files.playbtn = new widgets.button(this.files.label, {class: 'success', icon: 'oi oi-media-play'}, '');
        this.files.playbtn.hide();
        this.files.playbtn.node.classList.add('ml-2');
        this.files.playbtn.onClick = this.playbtnClick;
      
        this.files.deletebtn = new widgets.button(this.files.label, {class: 'danger', icon: 'oi oi-trash'}, '');
        this.files.deletebtn.hide();
        this.files.deletebtn.node.classList.add('ml-2');
        this.files.deletebtn.onClick = this.deletebtnClick;
        
        this.files.onSelect = this.onFileSelect;
        this.files.onUnselect = this.onFileUnselect;
        this.files.onDropFiles = (sender, droppedFiles) => {
          let files = [];
          for(let file in droppedFiles) {
            if(droppedFiles[file] instanceof File) files.push(droppedFiles[file]);
          };
          this.uploadFiles(files);        
        };

        this.newfile = new widgets.file(rootcontent, {});
        this.newfile.hide();
        this.files.uploadbtn = new widgets.button(this.files.label, {class: 'secondary', icon: 'oi oi-data-transfer-upload',inline: true}, '');
        this.files.uploadbtn.node.style.margin = '0px 10px';
        this.files.uploadbtn.onClick = () => {
          this.uploaddialog.show();
        };

        this.uploaddialog = new widgets.dialog(dialogcontent, null, _('Выберите язык аудиозаписи'));
        this.uploadLanguage = new widgets.select(this.uploaddialog , {id: 'uploadLanguage', value: this.languages, inline: true}, "");
        this.uploaddialog.savebtn.setLabel('Загрузить');
        this.uploaddialog.onSave = () => {
          this.newfile.enable();
          this.newfile.input.click();
          this.newfile.onChange = (sender) => {
            if (!sender.getValue() == ''){
              this.uploadFiles([sender.getValue()]);
            }
          };
        }; 

        this.recordsection = new widgets.section(this.files.label, {inline: true});
        this.recordsection.node.className = 'd-inline-block'
        await require('waverecorder', this.recordsection);

        this.recordsection.view.onUpdate = (sender) => {
          this.reload();
        }

        parent.onResize = () => {
          this.recordsection.resize();
        }

        this.audio = new widgets.audio(rootcontent, null);
        this.audio.hide();
        this.audio.onPlay = () => { this.files.playbtn.setValue({icon: 'oi oi-media-pause'}); };
        this.audio.onPause = () => { this.files.playbtn.setValue({icon: 'oi oi-media-play'}); };
      }

      function setValue(data) {
      }

      async function reload() {
        this.files.setValue({options: await this.asyncRequest('menuItems')});
        this.onFileUnselect(this.files);
      }

      function languageSelect(sender) {
        this.lastlanguage = sender.getValue();
        localStorage.setItem('lastlanguage', this.lastlanguage);
        this.formatUpdate(this.files.getValue()[0]);
      }

      function formatSelect(sender) {
        this.lastformat = sender.getValue();
        localStorage.setItem('lastformat', this.lastformat);
      }
      
      function onFileSelect(e, item){
        setTimeout(this.setPlayPause(), 100);
        this.lastdata = null;
        let value = e.tree.getDataById(item);
        if (typeof value.value == "undefined"){
          e.playbtn.show();
          if (!value.system){
            e.deletebtn.show(); 
          }
          this.sendRequest('get', {id: item}).success((data) => {
            this.lastdata = data;
            let languages = [];
            if (typeof data.languages !== "undefined"){
              for(let language in data.languages) {
                for(let i in this.languages) {
                  if(this.languages[i].id == language) {
                    languages.push(this.languages[i]);
                  }
                }
              }
            }
            this.lang.setValue({options: languages, value: this.lastlanguage});
            this.formatUpdate(data.id);
          });    
        }
      }

      function onFileUnselect(e){
        e.playbtn.hide();
        e.deletebtn.hide(); 
        this.lang.setValue({options: [], value: []});
        this.format.setValue({options: [], value: []});
      }

      function formatUpdate(item){
        let formats = [];
        let language = this.lang.getValue();
        if ((typeof this.lastdata.languages !== "undefined") && (typeof this.lastdata.languages[language] !== "undefined")){
          for (let index = 0, len = this.lastdata.languages[language].length; index < len; ++index) {
            for(let j in this.formats) {
              if(this.formats[j].id == this.lastdata.languages[language][index]) { 
                formats.push(this.formats[j]);
              }
            }
          }
        }
        this.format.setValue({options: formats, value: this.lastformat});
      }

      async function deletebtnClick() {
        let modalresult = await showdialog('Удаление файла','Вы уверены что действительно хотите удалить этот файл?',"error",['Yes','No']);
        if(modalresult=='Yes') {
          this.sendRequest('delete', {id: this.files.getValue()[0],language: this.lang.getValue(),format:this.format.getValue()}, 'rest/sound/custom').success(() => { 
            this.reload();
          });   
        }
      }

      function uploadFiles(files) {
        this.sendRequest('upload', {files: files, language: this.uploadLanguage.getValue()}, 'rest/sound/custom').success(() => { 
          this.reload();
        });   
        this.uploaddialog.hide();
      }
   
      function setPlayPause(){
        if((window.location.origin + '/'+urilocation+'?json=stream&file='+this.files.getValue()[0]!=this.audio.getValue())) {
          if(this.audio.audio.paused) {
            this.files.playbtn.setValue({icon: 'oi oi-media-play'});
          } else {
            this.files.playbtn.setValue({icon: 'oi oi-media-stop'});
          };
        } else {
          if(this.audio.audio.paused) {
            this.files.playbtn.setValue({icon: 'oi oi-media-play'});
          } else {
            this.files.playbtn.setValue({icon: 'oi oi-media-pause'});
          };
        }
      }

      function playbtnClick(){
        let uri = '/rest/sound?json=stream&id='+this.files.getValue()[0]+'&language='+this.lang.getValue()+'&format='+this.format.getValue();
        if((uri!=this.audio.getValue())&&(this.audio.audio.paused)) {
          this.audio.setValue(uri);
        }
        this.audio.playpause(this.audio);
      }

      </script>;
    <?php
  }

}

?>