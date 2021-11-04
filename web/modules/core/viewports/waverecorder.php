<?php

namespace core;

class WaveRecorder extends \view\ViewPort {

  public static function getViewLocation() {
    return 'waverecorder';
  }

  public static function getAPI(){
    return 'waverecorder';
  }

  public static function check() {
    return true;
  }

  public function implementation() {
    ?>
      <script>
      async function init(parent, data) {
        this.uri = 'rest/sound/custom';
        this.onUpdate = null;
        this.onError = null;
        this.record = new widgets.button(parent, {class: 'secondary', icon: 'oi oi-microphone',inline: true}, '');
        this.record.onClick = async function() {
          if(await this.recorder.start()) {
            this.record.hide();
            this.progress.show();
            this.stoprecord.show();
            this.recordPlay.hide();
            this.saveRecord.hide();
          } else {
            alert('Невозможно получить доступ к микрофону');
          }
        }.bind(this);
        
        this.stoprecord = new widgets.button(parent, {class: 'secondary', icon: 'oi oi-media-stop',inline: true}, '');
        this.stoprecord.onClick = async function() {
          this.progress.hide();
          await this.recorder.stop();
          this.record.show();
          this.stoprecord.hide();
          this.recordPlay.show();
          this.saveRecord.show();
          this.progress.setValue(0);
          this.audio.setValue(this.recorder.getValue());
        }.bind(this);
        this.stoprecord.hide();

        this.recordPlay = new widgets.button(parent, {class: 'secondary', icon: 'oi oi-media-play',inline: true}, '');
        this.recordPlay.onClick = function() {
          this.audio.playpause(this.audio);
        }.bind(this);
        this.recordPlay.hide();
        
        this.saveRecord = new widgets.button(parent, {class: 'secondary', inline: true}, 'Сохранить запись');
        this.saveRecord.onClick = function() {
          this.clipSavedialog.show();
        }.bind(this);   
        this.saveRecord.hide();

        this.recorder = await require('streamrecorder', null);
        this.recorder.onError = (sender, err) => {
          if(this.onError) this.onError(this, err);
        };

        this.progress = new widgets.volumemeter(parent, {value: 0});

        this.recorder.onVisual = (sender, value) => {
          this.progress.setValue(value);
        };
        this.progress.hide();
      
        this.clipSavedialog = new widgets.dialog(dialogcontent, null, _('Сохранение записи'));
        this.clipName = new widgets.input(this.clipSavedialog, {id: 'clipName'}, "введите название");
        this.clipLanguage = new widgets.select(this.clipSavedialog, {id: 'clipLanguage', value: await this.asyncRequest('languages'), inline: true}, "Язык");

        this.clipSavedialog.onSave = function() {
          this.sendRequest('record', {name: this.clipName.getValue(), language: this.clipLanguage.getValue(), file: this.recorder.getValue()}, this.uri).success(function() { 
            if(this.onUpdate) this.onUpdate(this);
            this.clipSavedialog.hide();
          }.bind(this));   
        }.bind(this); 
        
        this.audio = new widgets.audio(parent, null);
        this.audio.hide();
        this.audio.onPlay = function() { this.recordPlay.setValue({icon: 'oi oi-media-pause'}); }.bind(this);
        this.audio.onPause = function() { this.recordPlay.setValue({icon: 'oi oi-media-play'}); }.bind(this);
      }

      function setValue(data) {
        if(typeof data != 'undefined' && typeof data.uri != 'undefined') {
          this.uri = data.uri;
        }
      }

      function getValue() {
        return null;
      }


      </script>
    <?php
  }
}