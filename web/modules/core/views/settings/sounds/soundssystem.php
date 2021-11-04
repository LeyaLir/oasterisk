<?php

namespace core;

class SoundsSystemSettingsView extends \view\View {

  public static function getLocation() {
    return 'settings/sound/system';
  }

  public static function getAPI() {
    return 'sound/system';
  }

  public static function getViewLocation() {
    return 'sound/system';
  }

  public static function getMenu() {
    return (object) array('name' => 'Системные', 'prio' => 1, 'icon' => 'oi oi-globe');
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
     
        this.languages = await this.asyncRequest('languages', {}, 'rest/sound');
        this.lastlanguage = localStorage.getItem('lastlanguage');
        if(!this.lastlanguage) this.lastlanguage = this.languages[0].id;
        this.formats = await this.asyncRequest('formats', {}, 'rest/sound');
        this.lastformat = localStorage.getItem('lastformat');
        if(!this.lastformat) this.lastformat = this.formats[0].id;

        this.files = new widgets.tree(rootcontent, {id: 'filelist', options: await this.asyncRequest('menuItems'), height: '300px'}, "Список аудиофайлов");
        
        this.lang = new widgets.select(rootcontent, {id: 'language', value: [], inline: true}, "Язык");
        this.lang.onChange = this.languageSelect;
        this.format = new widgets.select(rootcontent, {id: 'format', value: [], inline: true}, "Формат");
        this.format.onChange = this.formatSelect;

        this.files.playbtn = new widgets.button(this.files.label, {class: 'success', icon: 'oi oi-media-play'}, '');
        this.files.playbtn.hide();
        this.files.playbtn.node.style.margin = '0px 10px';
        this.files.playbtn.onClick = this.playbtnClick;
        
        this.files.onSelect = this.onFileSelect;

        this.files.onUnselect = (e) => { 
          e.playbtn.hide();
        };

        this.audio = new widgets.audio(rootcontent, null);
        this.audio.hide();
        this.audio.onPlay = () => { this.files.playbtn.setValue({icon: 'oi oi-media-pause'}); };
        this.audio.onPause = () => { this.files.playbtn.setValue({icon: 'oi oi-media-play'}); };
      }

      function setValue(data) {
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

      function formatUpdate(e, item){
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
        if((window.location.origin + '/'+urilocation+'?json=stream&file='+this.files.getValue()[0]!=this.audio.getValue())&&(this.audio.audio.paused)) {
         this.audio.setValue('/rest/sound?json=stream&id='+this.files.getValue()[0]+'&language='+this.lang.getValue()+'&format='+this.format.getValue());
        }
        this.audio.playpause(this.audio);
      }

      </script>;
    <?php
  }

}

?>