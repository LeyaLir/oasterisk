<?php

namespace core;

class MusicOnHoldSettings extends \view\Collection {

  public static function getLocation() {
    return 'settings/general/musiconhold';
  }

  public static function getAPI() {
    return 'general/musiconhold';
  }

  public static function getViewLocation() {
    return 'general/musiconhold';
  }

  public static function getMenu() {
    return (object) array('name' => 'Музыка на удержании', 'prio' => 3, 'icon' => 'oi oi-musical-note', 'mode' => 'advanced'); //oi oi-headphones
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

        this.id = null;

        this.browseDialog = new widgets.dialog(dialogcontent, null, "Выбор директории");
        this.browseDialog.onOpen = this.loadDirectories;
        this.browseDialog.onSave = (dialog) => {
          data = dialog.getValue();
          if(data.directory.length>0) {
            this.directory.setValue(data.directory[0]);
            this.loadDirectory();
          } else {
            this.directory.setValue('');
          }
          return true;
        };

        this.dialogDirectory = new widgets.tree(this.browseDialog, {id: 'directory', height: '300px', expand: true}, 'Выберите директорию');
        this.browseDialog.savebtn.setLabel('Выбрать');
        this.browseDialog.closebtn.setLabel('Отмена');
        
        this.title = new widgets.input(parent, {id: 'title'}, "Отображаемое имя",  "Наименование класса, отображаемое в графическом интерфейсе");
        //this.id = new widgets.input(parent, {id: 'id', pattern: '[a-zA-Z0-9_-]+'},  "Наименование класса",  "Внутренний идентификатор класса");
        this.mode = new widgets.select(parent, {id: 'mode', value: [{id: 'files', title: 'Файлы'}, {id: 'quietmp3', title: 'MP3 с буферизацией (тихий)'}, {id: 'mp3', title: 'MP3 с буферизацией (громкий)'}, {id: 'quietmp3nb', title: 'MP3 без буферизации (тихий)'}, {id: 'mp3nb', title: 'MP3 без буферизации (громкий)'}, {id: 'custom', title: 'Приложение'}], clean: true, search: false}, "Режим");

        this.mode.onChange = (e) => { 
          if(e.getValue() == 'custom') {
            this.applicationsettings.show();
            this.directory.hide();
          } else {
            this.applicationsettings.hide();
            this.directory.show();
          }
        };

        this.directory = new widgets.input(parent, {id: 'directory', pattern: '[a-zA-Z0-9_/-]+'}, "Директория воспроизведения");
        this.browsebtn = new widgets.button(this.directory.inputdiv, {id: 'browsebtn', class: 'primary'}, _('Обзор...'));
        this.browsebtn.onClick = () => {
          this.browseDialog.show();
        };

        this.applicationsettings = new widgets.section(parent, null);
        this.application = new widgets.input(this.applicationsettings, {id: 'application', pattern: '[a-zA-Z0-9_/-${}]+'}, "Вызов приложения");
        this.format = new widgets.select(this.applicationsettings, {id: 'format', value: await this.asyncRequest('formats', null, 'rest/sound'), clean: true, search: false}, "Формат файлов");
        this.killescalationdelay = new widgets.input(this.applicationsettings, {id: 'kill_escalation_delay', pattern: '[0-9]+'}, "Задержка перед отключением сигнала");
        this.killmethod = new widgets.select(this.applicationsettings, {id: 'kill_method', value: [{id: 'process_group', title: 'Приложение и связанные процессы'}, {id: 'process', title: 'Только приложение'}], clean: true, search: false}, "Получатель сигнала отключения"); 
        this.digit = new widgets.input(parent, {id: 'digit', pattern: '[0-9*#]'}, "Клавиша доступа", "Если задано, при прослушивании музыки на удержании абонент может нажать эту клавишу, чтобы переключиться на соотвествующий класс музыки");
        
        this.announcement = new widgets.select(parent, {id: 'announcement', value: await this.asyncRequest('get-sounds'), clean: true, search: true}, "Звук уведомления", "Если задан, проигрывается абоненту при переводе на удержание, а также между треками");        
        this.sort = new widgets.select(parent, {id: 'sort', value: [{id: '', title: 'Без сортировки'},{id: 'random', title: 'Случайный порядок'}, {id: 'alpha', title: 'По алфавиту'}], clean: true, search: false}, "Сортировка"); 
              
        this.files = new widgets.tree(parent, {id: 'filelist', height: '300px', draggable: true, expand: true}, "Содержимое директории");
        this.files.onDropFiles = (sender, droppedFiles) => {
          let files = [];
          for(let file in droppedFiles) {
            if(droppedFiles[file] instanceof File) files.push(droppedFiles[file]);
          };
          this.uploadFiles(files);
        };
        
        this.files.onSelect = (e) => { 
          setTimeout(() => {
            if((window.location.origin + '/'+urilocation+'?json=audio&file='+this.files.getValue()[0]!=this.audio.getValue())) {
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
          }, 100);
          e.playbtn.show();
          e.deletebtn.show();
        };
        this.files.onUnselect = (e) => { 
          e.playbtn.hide();
          e.deletebtn.hide();
        };

        this.files.playbtn = new widgets.button(this.files.label, {class: 'success', icon: 'oi oi-media-play'}, '');
        this.files.playbtn.hide();;
        this.files.playbtn.node.classList.add('ml-2');

        this.files.deletebtn = new widgets.button(this.files.label, {class: 'danger', icon: 'oi oi-trash'}, '');
        this.files.deletebtn.hide();
        this.files.deletebtn.node.classList.add('ml-2');
        this.files.deletebtn.onClick = this.deleteFile;

        this.newfile = new widgets.file(parent, {});
        this.newfile.hide();
        this.files.uploadbtn = new widgets.button(this.files.label, {class: 'secondary', icon: 'oi oi-data-transfer-upload'}, '');
        this.files.uploadbtn.node.style.margin = '0px 10px';
        this.files.uploadbtn.onClick = () => {
          this.newfile.enable();
          this.newfile.input.click();
          this.newfile.onChange = (sender) => {
            if (!sender.getValue() == ''){
              this.uploadFiles([sender.getValue()]);
            }
          };
        };
        
        this.audio = new widgets.audio(parent, null);
        this.audio.hide();
        this.audio.onPlay = () => { this.files.playbtn.setValue({icon: 'oi oi-media-pause'}); };
        this.audio.onPause = () => { this.files.playbtn.setValue({icon: 'oi oi-media-play'}); };

        this.files.playbtn.onClick = () => { 
          if((window.location.origin + '/'+urilocation+'?json=audio&file='+this.files.getValue()[0]!=this.audio.getValue())&&(this.audio.audio.paused)) {
            this.audio.setValue('/'+urilocation+'?json=audio&file='+this.files.getValue()[0]);
          }
          this.audio.playpause(this.audio);
        };

        this.onAdd = this.addMusicProfile;
        this.onRemove = this.removeMusicProfile;
      }

      function setValue(data) {
        if(typeof data.id == 'undefined') data.id = null;
        this.parent.setValue(data);
        this.mode.onChange(this.mode);
        if (data.directory){
          this.loadDirectory();
        }
        
      }

      function getValue() {
        let result = rootcontent.getValue();
        result.id = this.data.id;
        return result;
      }

      function addMusicProfile() {
        rootcontent.show();
        this.setValue({id: null, title: 'Новый профиль', zones: [], mode: "quietmp3", directory: "moh", digit: "", announcement: "", sort: "", applicationsettings: "", format: "", kill_escalation_delay: "500", kill_method: "process_group"});
        setCurrentID(null);
        return true;
      };

      async function removeMusicProfile() {
        let modalresult = await showdialog('Удаление канала','Вы уверены что действительно хотите удалить этот класс?',"error",['Yes','No']);
        if(modalresult=='Yes') {
          this.remove();
        }
      }

      function loadDirectories() {
        this.sendRequest('get-directories').success((data) => {
          this.browseDialog.setValue({directory: {options: data, clean: true}});
          let path = this.directory.getValue();
          this.dialogDirectory.tree.select(this.dialogDirectory.tree.getNodeById(path));
          let id = '';
          let pathparts = path.split('/');
          for(let part in pathparts) {
            id += pathparts[part];
            let node = this.dialogDirectory.tree.getNodeById(id);
            if(node) this.dialogDirectory.tree.expand(node);
            id += '/';
          }
        });
      }

      async function loadDirectory() {
        let data = await this.asyncRequest('get-files', {directory: this.directory.getValue()});
        this.files.setValue({options: data, clean: true, noclean: true});
      }

      async function uploadFiles(files) {
        try {
          await this.asyncRequest('upload-files', {files: files, directory: this.directory.getValue()});
        } catch (e) {
        }
        this.loadDirectory();
      }

      async function deleteFile() {
        let modalresult = await showdialog('Удаление файла','Вы уверены что действительно хотите удалить этот файл?',"error",['Yes','No']);
        if(modalresult=='Yes') {
          await this.asyncRequest('delete-file', {file: this.files.getValue()[0], directory: this.directory.getValue()});
          this.loadDirectory();
        }
      }

      </script>
    <?php
  }
}

?>