<?php

namespace core\views\settings\backupandrestore;

use Piwik\Ini\IniReader;

class Module {

  private static $versions = array(
    '0.9' => array(__CLASS__, 'restore_09'),
  );

  private static $asterisketc = null;
  private static $asteriskdb = null;

  protected static function init() {
    if((self::$asterisketc==null)||(self::$asteriskdb==null)) {
      global $cache;
      self::$asterisketc=$cache->get('asterisketc');
      self::$asteriskdb=$cache->get('asteriskdb');
      if((!self::$asterisketc)||(!self::$asteriskdb)) {
        $reader = new IniReader();
        $data = $reader->readFile('/etc/asterisk/asterisk.conf');
        if(isset($data['directories']['astetcdir'])) self::$asterisketc=$data['directories']['astetcdir'];
        if(isset($data['directories']['astdbdir'])) self::$asteriskdb=$data['directories']['astdbdir'];
        $cache->set('asterisketc',self::$asterisketc,60);
        $cache->set('asteriskdb',self::$asteriskdb,60);
      }
    }
  }

  public function register() {
    $result = array("path" => 'settings/backupandrestore', "menu" => array("Резервные копии", 13, "oi oi-collapse-down"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= in_array('settings_reader', $permissions['privs']);
    $result &= in_array('dialplan_reader', $permissions['privs']);
    $result &= in_array('security_reader', $permissions['privs']);
//    $result &= isset($modules['codec']['adpcm'])&&$modules['codec']['adpcm']['loaded'];
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  protected static function get_metadata($source) {
    $data = false;
    $file = null;
    if(file_exists($_SERVER['DOCUMENT_ROOT'].'/../backups/'.$source)) {
      $file=$_SERVER['DOCUMENT_ROOT'].'/../backups/'.$source;
    } elseif((strpos($source,sys_get_temp_dir())===0)&&file_exists($source)) {
      $file=$source;
    }
    if(($file!=null)&&file_exists($file)) {
      $zip = new \ZipArchive;
      if(($ret = $zip->open($file)) === TRUE) {
        $fd = $zip->getStream('manifest.xml');
        if($fd) {
          $contents = stream_get_contents($fd);
          fclose($fd);
          try {
            $data = new \SimpleXMLElement($contents);
          } catch(Exception $e) {
            $data = false;
          }
        }
      }
    } else {
      try {
        $data = new \SimpleXMLElement($source);
      } catch(Exception $e) {
        $data = false;
      }
    }
    return $data;
  }

  protected static function new_metadata($name) {
    $data = new \SimpleXMLElement('<backup></backup>');
    $data->addChild('title',$name);
    $versions = array_keys(self::$versions);
    $lastversion=array_pop($versions);
    $data->addChild('version',$lastversion);
    $dt = new \DateTime();
    $data->addChild('date',$dt->format(\DateTime::ISO8601));
    return $data->asXML();
  }

  protected static function extract_to_temp($source) {
    $result = false;
    if(file_exists($_SERVER['DOCUMENT_ROOT'].'/../backups/'.$source)) {
      $zip = new \ZipArchive;
      if(($ret = $zip->open($_SERVER['DOCUMENT_ROOT'].'/../backups/'.$source)) === TRUE) {
        $tmpdir = tempnam(sys_get_temp_dir(), 'OTK');
        if(unlink($tmpdir)&mkdir($tmpdir, 0700)) {
          if($zip->extractTo($tmpdir)) {
            $result=$tmpdir;
          } else {
            self::recursiveRemoveDirectory($tmpdir);
          }
        }
        $zip->close();
      }
    }
    return $result;
  }

  protected static function restore_09($source) {
    $result = false;
    $extractdir = self::extract_to_temp($source);
    if($extractdir) {
      if(file_exists($extractdir.'/config')&&file_exists($extractdir.'/db')) {
        self::recursiveRemoveDirectory(self::$asterisketc, true);
        unlink(self::$asteriskdb.'/astdb.sqlite3');
        self::copyDirectory($extractdir.'/config',self::$asterisketc);
        self::copyDirectory($extractdir.'/db',self::$asteriskdb);
        $result = true;
      }
      self::recursiveRemoveDirectory($extractdir);
    }
    return $result;
  }

  protected static function copyDirectory($source, $destination) {
    foreach(glob("{$source}/*") as $file) {
        if(is_dir($file)) {
            mkdir($destination.'/'.basename($file),0770);
            self::copyDirectory($file,$destination.'/'.basename($file));
        } else {
            copy($file,$destination.'/'.basename($file));
        }
    }
  }

  protected static function recursiveRemoveDirectory($directory, $first=false) {
    foreach(glob("{$directory}/*") as $file) {
        if(is_dir($file)) {
            self::recursiveRemoveDirectory($file);
        } else {
            unlink($file);
        }
    }
    if(!$first) rmdir($directory);
  }

  protected static function createbackup($name) {
    if(!extension_loaded('zip')) {
        return false;
    }
    $result = false;
    $tmpdir = tempnam(sys_get_temp_dir(), 'OTK');
    if(unlink($tmpdir)&mkdir($tmpdir, 0770)) {
      mkdir($tmpdir.'/config', 0770);
      mkdir($tmpdir.'/db', 0770);
      self::copyDirectory(self::$asterisketc,$tmpdir.'/config');
      copy(self::$asteriskdb.'/astdb.sqlite3',$tmpdir.'/db/astdb.sqlite3');
      $zip = new \ZipArchive();
      $dt = new \DateTime();
      $destination=$_SERVER['DOCUMENT_ROOT'].'/../backups/'.$dt->format('YmdHis').'.zip';
      if($zip->open($destination, \ZIPARCHIVE::CREATE)) {
        if(is_dir($tmpdir) === true) {
          $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tmpdir), \RecursiveIteratorIterator::SELF_FIRST);
          foreach ($files as $file) {
            $file = str_replace('\\', '/', $file);

            // Ignore "." and ".." folders
            if(in_array(substr($file, strrpos($file, '/')+1), array('.', '..'))) continue;
            $file = realpath($file);

            if(is_dir($file) === true) {
                $zip->addEmptyDir(str_replace($tmpdir . '/', '', $file . '/'));
            } else if(is_file($file) === true) {
                $zip->addFromString(str_replace($tmpdir . '/', '', $file), file_get_contents($file));
            }
          }
        } else if(is_file($source) === true) {
          $zip->addFromString(basename($tmpdir), file_get_contents($source));
        }
        $zip->addFromString('manifest.xml',self::new_metadata($name));
        $result = true;
      }
      self::recursiveRemoveDirectory($tmpdir);
      $result = $result&&$zip->close();
    }
    return $result;
  }

  private static function backupcmp(&$a, &$b) {
    return strcmp($a['time'],$b['time']);
  }

  public function json() {
    self::init();
    global $permissions;
    global $cache;
    $result = array();
    switch($_GET['json']) {
      case "upload": {
        $result['code']=1;
        if(isset($_POST['data'])) {
          $result['code']=2;
          $tmpfile = tempnam(sys_get_temp_dir(), 'OTK');
          if(unlink($tmpfile)&&(file_put_contents($tmpfile,base64_decode(substr($_POST['data'],strpos($_POST['data'],',')+1)))!==FALSE)) {
            $result['code']=3;
            $metadata=self::get_metadata($tmpfile);
            if($metadata) {
              $result['code']=4;
              if(isset(self::$versions[(string)$metadata->version])) {
                $result['code']=5;
                try {
                  $dt = \DateTime::createFromFormat(\DateTime::ISO8601,(string)$metadata->date);
                  if($dt===FALSE) {
                    throw new \Exception('Unable to create date from string');
                  }
                  $destination=$_SERVER['DOCUMENT_ROOT'].'/../backups/'.$dt->format('YmdHis').'.zip';
                } catch(\Exception $e) {
                  $dt = new \DateTime();
                  $destination=$_SERVER['DOCUMENT_ROOT'].'/../backups/'.$dt->format('YmdHis').'.zip';
                }
                if(copy($tmpfile,$destination)) {
                  $result['code']=0;
                  touch($destination,$dt->getTimestamp());
                }
              }
            }
            unlink($tmpfile);
          }
        }
      } break;
      case "remove": {
        if(isset($_GET['codename'])&&in_array('security_writer', $permissions['privs'])&&in_array('settings_writer', $permissions['privs'])&&in_array('dialplan_writer', $permissions['privs'])) {
          $result['status'] = 'Fail';
          if(file_exists($_SERVER['DOCUMENT_ROOT'].'/../backups/'.$_GET['codename'].'.zip')) {
             unlink($_SERVER['DOCUMENT_ROOT'].'/../backups/'.$_GET['codename'].'.zip');
             $result['status'] = 'Success';
          }
        }
      } break;
      case "restore": {
        $result['status'] = 'Fail';
        $result['code'] = 500;
        if(isset($_GET['codename'])&&in_array('security_writer', $permissions['privs'])&&in_array('settings_writer', $permissions['privs'])&&in_array('dialplan_writer', $permissions['privs'])) {
          if(file_exists($_SERVER['DOCUMENT_ROOT'].'/../backups/'.$_GET['codename'].'.zip')) {
            $metadata = self::get_metadata($_GET['codename'].'.zip');
            if($metadata) {
              if(isset(self::$versions[(string)$metadata->version])) {
                if(self::$versions[(string)$metadata->version]($_GET['codename'].'.zip')) {
                  global $ami;
                  try {
                    $ami->send_request('Command', array('Command' => 'core restart gracefully'));
                  } catch(\Exception $e) {
                    ;
                  }
                  $cache->delete('modules');
                  $result['status'] = 'Success';
                  $result['code'] = 0;
                }
              }
            }
          }
        }
      } break;
      case "create": {
        if(isset($_GET['codename'])) {
          $ret = self::createBackup($_GET['codename']);
          if ($ret !== true) {
            $result['status'] = 'Fail';
            $result['code'] = $ret;
            error_log(sprintf('Failed with %d', $result['code']));
          } else {
            $result['status'] = 'Success';
            $result['code'] = 0;
          }
        }
      } break;
      case "list": {
        $list = array();
        $dir = $_SERVER['DOCUMENT_ROOT'].'/../backups/';
        if(is_dir($dir)) {
          if($dh = opendir($dir)) {
            while(($file = readdir($dh)) !== false) {
              $metadata = self::get_metadata($file);
              if($metadata) {
                $info = array();
                $info['codename']=substr($file,0,-4);
                $info['name']=(string)$metadata->title;
                $info['time']=(string)$metadata->date;
                $list[]=$info;
              }
            }
            closedir($dh);
          }
        }
        uasort($list, array(__CLASS__, 'backupcmp'));
        $result['backups']=array_values($list);
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $permissions;
    global $location;
    ?>
    <script>
      function upload(event, obj) {
        var reader = new FileReader();
        reader.onloadend = function(evt) {
          if(evt.target.readyState == FileReader.DONE) {
            $.ajax({type: "POST", url: '/<?=$location?>?json=upload', dataType: 'json', data: {data: evt.target.result}}).done(function(data) {
              if(data.code>0) {
                switch(data.code) {
                  case 1: showalert('warning','Не передан файл резервной копии'); break;
                  case 2: showalert('warning','Невозможно сохранить файл резервной копии'); break;
                  case 3: showalert('warning','Файл не является файлом резервной копии'); break;
                  case 4: showalert('warning','Версия формата резервной копии не поддерживается, обновите OAS´terisk'); break;
                  case 5: showalert('warning','Невозможно получить дату резервной копии'); break;
                  default: showalert('warning','Не удалось загрузить файл резервной копии');
                }
              } else {
                showalert('success','Резервная копия успешно загружена');
                loadBackups();
              }
            });
          }
        }
        reader.readAsDataURL(event.target.files[0]);
      }

      function loadBackups() {
        $.getJSON('/<?=$location?>',{json: 'list'}).done(function(data) {
          var backups=$('#backup-list').html('');
          if(data.backups.length) {
            backups.append('<li class="list-group-item list-group-item-light">Резервные копии</li>');
            for(var i = 0; i < data.backups.length; i++) {
<?php
  if(in_array('security_writer', $permissions['privs'])&&in_array('settings_writer', $permissions['privs'])&&in_array('dialplan_writer', $permissions['privs'])) {
?>
              backups.append('<li class="list-group-item list-group-item"><span class="badge badge-pill badge-secondary">'+getDateTime(new Date(data.backups[i].time))+'</span> '+data.backups[i].name+'<span class="btn-group right" style="top: 0.3rem;"><a href="/backups/'+data.backups[i].codename+'.zip" class="btn btn-primary">Скачать</a><button type="button" class="btn btn-warning" onClick="restoreConfig(\''+data.backups[i].codename+'\')">Восстановить</button><button type="button" class="btn btn-danger" onClick="deleteBackup(\''+data.backups[i].codename+'\')">Удалить</button></span</li>');
<?php } else { ?>
              backups.append('<li class="list-group-item list-group-item"><span class="badge badge-pill badge-secondary">'+getDateTime(new Date(data.backups[i].time))+'</span> '+data.backups[i].name+'<span class="btn-group right" style="top: 0.3rem;"><a href="/backups/'+data.backups[i].codename+'.zip" class="btn btn-primary">Скачать</a></span</li>');
<?php } ?>
            }
          } else {
            backups.append('<li class="list-group-item list-group-item-danger">Резервных копий не обнаружено</li>');
          }
        });
      }

      function deleteBackup(name) {
        showdialog('Удалить резервную копию','Вы уверены что хотите удалить резервную копию?','error',['Yes','No'], function(result) { 
          if(result=='Yes') {
            $.getJSON('/<?=$location?>',{json: 'remove', codename: name}).done(function(data) {
              if(data.status=='Success') {
                loadBackups();
              } else {
                showalert('danger','Не удается удалить резервную копию');
              }
            });
          }
        });
      }

      function restoreConfig(name) {
        showdialog('Заменить конфигурацию','Вы уверены что хотите заменить текущую конфигурацию из файла резервной копии?','warning',['Yes','No'], function(result) { 
          if(result=='Yes') {
            $.getJSON('/<?=$location?>',{json: 'restore', codename: name}).done(function(data) {
              if(data.status=='Success') {
                showalert('success','Резервная копия успешно восстановлена');
                loadBackups();
              } else {
                showalert('danger','Не удается восстановить конфигурацию из резервной копии');
              }
            });
          }
        });
      }

      function createBackup(obj) {
        var dialog = $('#backup-dialog');
        if(typeof obj == "undefined") {
          dialog.modal('show');
        } else {
          var codename = dialog.find('#codename');
          if(codename.get(0).checkValidity()) {
            dialog.modal('hide');
            $.getJSON('/<?=$location?>',{json: 'create', codename: codename.val()}).done(function(data) {
              if(data.status=='Success') {
                showalert('success','Резервная копия успешно создана');
                loadBackups();
              } else {
                showalert('danger','Не удается создать резервную копию');
              }
            });
          } else {
            showalert('warning','Не корректное имя резервной копии');
          }
        }
      }

      $(function () {
        loadBackups();
      });
    </script>
    <?php
  }

  public function render() {
    global $permissions;
    ?>
         <div class="modal fade" id="backup-dialog" tabindex="-1" role="dialog" aria-hidden="true">
           <div class="modal-dialog" role="document">
             <div class="modal-content">
               <div class="modal-header">
                 <h5 class="modal-title" id="exampleModalLabel">Создание резервной копии</h5>
                 <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                   <span aria-hidden="true">&times;</span>
                 </button>
               </div>
             <div class="modal-body">
               <div class="form-group">
                 <label for="codename">Наименование резервной копии</label>
                 <input type="text" class="form-control" id="codename" placeholder="Введите имя файла резервной копии" pattern="[a-zA-Z0-9а-яА-Я\-_ ]+">
               </div>
             </div>
             <div class="modal-footer">
               <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
               <button type="button" class="btn btn-primary" onClick='createBackup(this)'>Создать</button>
             </div>
           </div>
         </div>
       </div>
       <div class="form-group">
        <ul class="list-group" id='backup-list'>
        </ul>
       </div>
       <div class="form-group">
         <button style="margin-right: 1rem;" class="btn btn-success" onClick="createBackup()">Создать резервную копию</button><input id="backup-upload" class="custom-file-input" style="min-width:0px; max-width:0px;" onchange="upload(event,this)" accept=".zip" type="file"><button class="btn btn-info" onclick="$(this).prev().click()">Загрузить резервную копию</button>
       </div>
    <?php
  }

}

?>