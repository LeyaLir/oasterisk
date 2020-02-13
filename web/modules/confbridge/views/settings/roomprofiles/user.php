<?php

namespace confbridge;

class UserSettings extends \core\ViewModule {

  public static function getValue(&$array, $key, $default) {
    if(isset($array[$key])) return $array[$key];
    return $default;
  }

  public static function setValue(&$array, $key, $value) {
    if(isset($array[$key])&&($value==="")) unset($array[$key]);
    if($value!=='') $array[$key] = $value;
    if(count($array)==0) return false;
    return true;
  }

  public static function setSectionValue(&$array, $section, $key, $value) {
    if(isset($array[$section])) {
      if(!self::setValue($array[$section],$key,$value)&&(count($array[$section])==0)) unset($array[$section]);
    }
  }

  public static function getLocation() {
    return 'settings/roomprofiles/user';
  }

  public static function getMenu() {
    return array('Профили участников', 2, "oi oi-person");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-confbridge');
    return $result;
  }

  public static function getZoneInfo() {
    $result = array();
    $result['zoneClass'] = 'confbridge_profile';
    $result['getObjects'] = function () {
                              $reader = new \IniReader();
                              $data = $reader->readFile('/etc/asterisk/confbridge.conf');
                              $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
                              $profiles=array();
                              foreach($data as $k => $v) {
                                if(isset($v['type'])&&($v['type']=='user')) {
                                  $profile=array();
                                  $profile['id'] = $k;
                                  $profile['text'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
                                  $profile['admin'] = self::getValue($v, 'admin', false);;
                                  $profile['marked'] = self::getValue($v, 'marked', false);
                                  $profiles[]=$profile;
                                }
                              }
                              return $profiles;
                            };
    return $result;
  }

  public static function getObjects() {
    $getObjects = self::getZoneInfo()['getObjects'];
    return $getObjects();
  }

  public function json() {
    global $permissions;
    $zonesmodule=new \core\SecZones;
    if($zonesmodule) $zonesmodule->getCurrentSeczones();
    $result = array();
    switch($_GET['json']) {
      case "user-profiles": {
        $result['profiles'] = array();
        $profiles=self::getObjects();
        foreach($profiles as $profile) {
          if(self::checkEffectivePriv('confbridge_profile', $profile['id'], 'settings_reader')) $result['profiles'][]=array('id' => $profile['id'], 'title' => $profile['text'], 'admin' => $profile['admin'], 'marked' => $profile['marked']);
        }
      } break;
      case "user-profile": {
        if(isset($_GET['user'])&&self::checkEffectivePriv('confbridge_profile', $_GET['user'], 'settings_reader')) { 
          $profile = array();
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
          if(isset($data[$_GET['user']])) {
            $k = $_GET['user'];
            $v = $data[$k];
            if(isset($v['type'])&&($v['type']=='user')) {
              $profile['id'] = $k;
              $profile['title'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
              $profile['admin'] = self::getValue($v, 'admin', false);;
              $profile['marked'] = self::getValue($v, 'marked', false);
              $profile['startmuted'] = self::getValue($v, 'startmuted', false);
              $profile['quiet'] = self::getValue($v, 'quiet', false);
              $profile['music_on_hold_when_empty'] = self::getValue($v, 'music_on_hold_when_empty', false);
              $profile['music_on_hold_class'] = self::getValue($v, 'music_on_hold_class', 'default');
              $profile['announce_user_count'] = self::getValue($v, 'announce_user_count', false);
              $profile['announce_user_count_all'] = self::getValue($v, 'announce_user_count_all', false);
              $profile['announce_only_user'] = self::getValue($v, 'announce_only_user', false);
              $profile['wait_marked'] = self::getValue($v, 'wait_marked', false);
              $profile['end_marked'] = self::getValue($v, 'end_marked', false);
              $profile['dsp_drop_silence'] = self::getValue($v, 'dsp_drop_silence', false);
              $profile['dsp_talking_threshold'] = self::getValue($v, 'dsp_talking_threshold', 160);
              $profile['dsp_silence_threshold'] = self::getValue($v, 'dsp_silence_threshold', 2500);
              $profile['talk_detection_events'] = self::getValue($v, 'talk_detection_events', false);
              $profile['denoise'] = self::getValue($v, 'denoise', false);
              $profile['jitterbuffer'] = self::getValue($v, 'jitterbuffer', false);
              $profile['pin'] = self::getValue($v, 'pin', '');
              $profile['announce_join_leave'] = self::getValue($v, 'announce_join_leave', false);
              $profile['announce_join_leave_review'] = self::getValue($v, 'announce_join_leave_review', false);
              $profile['dtmf_passthrough'] = self::getValue($v, 'dtmf_passthrough', false);
              $profile['announcement'] = self::getValue($v, 'announcement', '');
              $profile['timeout'] = self::getValue($v, 'timeout', 0);
              if($zonesmodule&&!self::checkZones()) {
                $profile['zones']=$zonesmodule->getObjectSeczones('confbridge_profile', $k);
              }
              $profile['readonly']=!slef::checkEffectivePriv('confbridge_profile', $k, 'settings_writer');
            }
          }
          $result=$profile;
        }
      } break;
      case "set-user-profile": {
        if(isset($_GET['id'])&&self::checkEffectivePriv('confbridge_profile', $_GET['id'], 'settings_writer')) {
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
          $writer = new \IniWriter();
          if(isset($_GET['orig_id'])&&($_GET['orig_id']!='')&&($_GET['orig_id']!=$_GET['id'])) {
            if(isset($data[$_GET['id']])) {
              $result['profile_id']=';exists';
              break;
            }
            if($zonesmodule&&!self::checkZones()) {
              foreach($zonesmodule->getObjectSeczones('confbridge_profile', $_GET['orig_id']) as $zone) {
                 $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['orig_id']);
              }
            }
            if(isset($data[$_GET['orig_id']]))
              unset($data[$_GET['orig_id']]);
            $data[$_GET['id']]=array();
          }
          if((!isset($_GET['orig_id']))||$_GET['orig_id']=='') {
            if(isset($data[$_GET['id']])) {
              $result['profile_id']=';exists';
              break;
            }
            if($zonesmodule&&!empty($permissions['zones'])) {
              $eprivs = $zonesmodule->getCurrentPrivs('confbridge_profile', $_GET['id']);
              $zone = isset($eprivs['settings_writer'])?$eprivs['settings_writer']:false;
              if(!$zone) $zone = isset($eprivs['settings_reader'])?$eprivs['settings_reader']:false;
              if($zone) {
                $zonesmodule->addSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
              } else {
                $result['profile_id']=';deny';
                break;
              }
            }
            $data[$_GET['id']]=array();
          }
          if(getModuleByPath('settings/security/seczones')&&($zonesmodule&&!self::checkZones)) {
            $zones = $zonesmodule->getObjectSeczones('confbridge_profile', $_GET['id']);
            foreach($zones as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
            }
            if(isset($_GET['zones'])) foreach($_GET['zones'] as $zone) {
              $zonesmodule->addSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
            }
          }
          self::setSectionValue($data, $_GET['id'], 'type', 'user');

          self::setSectionValue($data, $_GET['id'], 'admin', $_GET['admin']);
          self::setSectionValue($data, $_GET['id'], 'marked', $_GET['marked']);
          self::setSectionValue($data, $_GET['id'], 'startmuted', $_GET['startmuted']);
          self::setSectionValue($data, $_GET['id'], 'quiet', $_GET['quiet']);
          self::setSectionValue($data, $_GET['id'], 'music_on_hold_when_empty', $_GET['music_on_hold_when_empty']);
          self::setSectionValue($data, $_GET['id'], 'music_on_hold_class', $_GET['music_on_hold_class']);
          self::setSectionValue($data, $_GET['id'], 'announce_user_count', $_GET['announce_user_count']);
          self::setSectionValue($data, $_GET['id'], 'announce_user_count_all', $_GET['announce_user_count_all']);
          self::setSectionValue($data, $_GET['id'], 'announce_only_user', $_GET['announce_only_user']);
          self::setSectionValue($data, $_GET['id'], 'wait_marked', $_GET['wait_marked']);
          self::setSectionValue($data, $_GET['id'], 'end_marked', $_GET['end_marked']);
          self::setSectionValue($data, $_GET['id'], 'dsp_drop_silence', $_GET['dsp_drop_silence']);
          self::setSectionValue($data, $_GET['id'], 'dsp_talking_threshold', $_GET['dsp_talking_threshold']);
          self::setSectionValue($data, $_GET['id'], 'dsp_silence_threshold', $_GET['dsp_silence_threshold']);
          self::setSectionValue($data, $_GET['id'], 'talk_detection_events', $_GET['talk_detection_events']);
          self::setSectionValue($data, $_GET['id'], 'denoise', $_GET['denoise']);
          self::setSectionValue($data, $_GET['id'], 'jitterbuffer', $_GET['jitterbuffer']);
          self::setSectionValue($data, $_GET['id'], 'pin', $_GET['pin']);
          self::setSectionValue($data, $_GET['id'], 'announce_join_leave', $_GET['announce_join_leave']);
          self::setSectionValue($data, $_GET['id'], 'announce_join_leave_review', $_GET['announce_join_leave_review']);
          self::setSectionValue($data, $_GET['id'], 'dtmf_passthrough', $_GET['dtmf_passthrough']);
          self::setSectionValue($data, $_GET['id'], 'announcement', $_GET['announcement']);
          self::setSectionValue($data, $_GET['id'], 'timeout', $_GET['timeout']);
          $comments[$_GET['id']][';title'] = $_GET['title'];
          $writer->comments=$comments;
          file_put_contents('/etc/asterisk/confbridge.conf', $writer->writeToString($data));
          $confmodule = new \confbridge\ConfbridgeModule();
          if($confmodule&&$confmodule->configReload()) {
            $result['profile_id']=$_GET['id'];
          }
        }
      } break;
      case "remove-user-profile": {
        if(isset($_GET['id'])&&self::checkEffectivePriv('confbridge_profile', $_GET['id'], 'settings_writer')) {
          $result['profile_id']='';
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          if(isset($data[$_GET['id']])) {
            $v = $data[$_GET['id']];
            if(isset($v['type'])&&($v['type']=='user')) {
              if($zonesmodule) {
                foreach($zonesmodule->getObjectSeczones('confbridge_profile', $_GET['id']) as $zone) {
                  $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
                }
              }
              unset($data[$_GET['id']]);
              $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
              $writer = new \IniWriter();
              $writer->comments=$comments;
              file_put_contents('/etc/asterisk/confbridge.conf', $writer->writeToString($data));
              $confmodule = new \confbridge\ConfbridgeModule();
              if($confmodule&&$confmodule->configReload()) {
                $result['profile_id']='';
              }
            }
          }
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
      <script>
      var user_profile_id='';
      function updateUserProfiles() {
        $.getJSON('/<?=$location?>',{json: 'user-profiles'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.profiles.length) {
            for(var i = 0; i < data.profiles.length; i++) {
              if(data.profiles[i].id==user_profile_id) hasactive=true;
              if(data.profiles[i].marked&&data.profiles[i].admin) status = 'danger';
              else if(data.profiles[i].admin) status = 'warning';
              else if(data.profiles[i].marked) status = 'success';
              else status='';
              items.push({id: data.profiles[i].id, title: (data.profiles[i].title!='')?data.profiles[i].title:data.profiles[i].id, active: data.profiles[i].id==user_profile_id, class: status});
            }
          }
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            window.history.pushState(user_profile_id, $('title').html(), '/<?=$location?>');
            user_profile_id='';
            if(data.profiles.length>0) loadUserProfile(data.profiles[0].id);
          } else {
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
            sidebar_apply(sbapply);
            loadUserProfile(user_profile_id);
          }
        });
      }

      function loadUserProfile(profile_id) {
        $.getJSON('/<?=$location?>',{json: 'user-profile', user: profile_id}).done(function(data) {
            if(data.id==profile_id) {
              user_profile_id=data.id;
              rightsidebar_activate('#sidebarRightCollapse', user_profile_id);
              rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
              card.setValue(data);
              card.show();
              sidebar_apply(data.readonly?null:sbapply);
              if(data.readonly) card.disable(); else card.enable();
            }
        });
      }

      function sendUserProfileData() {
        var data = card.getValue();
        data.orig_id=user_profile_id;
        data.json = 'set-user-profile';
        $.getJSON('/<?=$location?>', data).done(function(data) {
         if(data.profile_id[0]==';') {
            switch(data.profile_id) {
              case ";exists": showalert('danger','Профиль с таким идентификатором уже существует'); break;
            }
          } else {
            showalert('success','Профиль меню конференц-комнаты успешно изменен');
            user_profile_id=data.profile_id;
            updateUserProfiles();
          }
        });
      }

      function sendUserProfile() {
        var proceed = false;
        var data = card.getValue();
        data.orig_id = user_profile_id;
        if(data.id=='') {
          showalert('warning','Не задан идентификатор профиля');
          return false;
        }
        if((data.orig_id!='')&&(data.id!=data.orig_id)) {
          showdialog('Идентификатор профиля изменен','Выберите действие с профилем:',"warning",['Rename','Copy', 'Cancel'],function(e) {
            if(e=='Rename') {
              proceed=true;
            }
            if(e=='Copy') {
              proceed=true;
              user_profile_id='';
            }
            if(proceed) {
              sendUserProfileData();
            }
          });
        } else {
          proceed=true;
        }
        if(proceed) {
          sendUserProfileData();
        }
      }

      function addUserProfile() {
        user_profile_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        var data = {
          id: 'new_user',
          title: 'Профиль участника',
          admin: '',
          marked: '',
          startmuted: '',
          quiet: '',
          music_on_hold_when_empty: '',
          music_on_hold_class: '',
          announce_user_count: '',
          announce_user_count_all: '',
          announce_only_user: '',
          wait_marked: '',
          end_marked: '',
          dsp_drop_silence: '',
          dsp_talking_threshold: '',
          dsp_silence_threshold: '',
          talk_detection_events: '',
          denoise: '',
          jitterbuffer: '',
          announce_join_leave: '',
          announce_join_leave_review: '',
          dtmf_passthrough: '',
          timeout: '',
          pin: '',
          announcement: ''
        }
        card.setValue(data);
        card.show();
        card.enable();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removeUserProfile() {
        showdialog('Удаление профиля','Вы уверены что действительно хотите удалить профиль участника?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = {};
            data.json = 'remove-user-profile';
            data.id = user_profile_id;
            $.getJSON('/<?=$location?>', data).done(function(data) {
              user_profile_id='';
              updateUserProfiles();
            });
          }
        });
      }

      function sbselect(e, item) {
        loadUserProfile(item);
      }

      function sbapply(e) {
        sendUserProfile();
      }

<?php
  if(self::checkPriv('settings_writer')) {
?>

      function sbadd(e) {
        addUserProfile();
      }

      function sbdel(e) {
        removeUserProfile();
      }

<?php
  } else {
?>

    var sbadd=null;
    var sbdel=null;

<?php
  }
?>

      $(function () {
        var items=[];
        rightsidebar_set('#sidebarRightCollapse', items);
        rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
        sidebar_apply(null);
        var cont = null;
        card = new widgets.section(rootcontent,null);
        obj = new widgets.input(card, {id: 'id', pattern: '[a-zA-Z0-9_-]+'}, "Идентификатор профиля");
        obj = new widgets.input(card, {id: 'title'}, "Наименование профиля");
<?php
        if(getModuleByPath('settings/security/seczones')) {
          $zonesmodule=getModuleByClass('core\SecZones');
          if($zonesmodule) $zonesmodule->getCurrentSeczones();
          if($zonesmodule&&self::checkZones()) {
            printf('var values = [];');
            foreach($zonesmodule->getSeczones() as $zone => $name) {
              printf('values.push({id: "%s", text: "%s"});', $zone, $name);
            }
            printf('obj = new widgets.collection(card, {id: "zones", value: values}, "Зоны безопасности");');
          }
        }
?>
        var subcard = new widgets.section(card,null);
        subcard.node.classList.add('row');
        cont = new widgets.columns(subcard,2);
        cont.node.classList.add('form-group');
        obj = new widgets.checkbox(cont, {id: 'admin', value: false}, "Администратор", "Администратор конференц-комнаты имеет право управления параметрами конференц комнаты, в частности, установкой паролей, пинкодов и отключением участников конференции.");
        cont = new widgets.columns(subcard,2);
        cont.node.classList.add('form-group');
        obj = new widgets.checkbox(cont, {id: 'marked', value: false}, "Ведущий участник", "Имеет право создания закрытых конференц-команат и может подключаться к конференц-комнатам за пределами допустимых окон доступа.");
        obj = new widgets.checkbox(card, {single: true, id: 'startmuted', value: false}, "Отключить микрофон при подключении к конференц-комнате");
        obj = new widgets.checkbox(card, {single: true, id: 'quiet', value: false}, "Не анонсировать подключение и отключение других участников", "Если опция включена, участнику не анонсируются подключения и отключения других абонентов, включая служебное уведомление о факте подключения и отключения абонентов.");
        obj = new widgets.checkbox(card, {single: true, id: 'music_on_hold_when_empty', value: false}, "Музыка на удержании при пустой комнате", "Проигрывает музыку на удержании, если участник является единственным в конференц-комнате");
        obj = new widgets.select(card, {id: 'music_on_hold_class', value: []}, "Класс музыки на удержании");
        obj = new widgets.checkbox(card, {single: true, id: 'announce_user_count', value: false}, "Озвучивать текущее количество участников","Озвучивает абоненту текущее количество участников конференц- комнаты при подключении к конференции, без учета самого абонента.");
        obj = new widgets.checkbox(card, {single: true, id: 'announce_user_count_all', value: false}, "Анонсировать новое количество участников","Анонсирует всем участникам конференц-комнаты общее число участников сразу после подключения абонента, за исключением самого участника.");
        obj = new widgets.checkbox(card, {single: true, id: 'announce_only_user', value: false}, "Озвучивать приветствие при пустой комнате","Озвучивает уведомление абоненту о том, что он является единственным участником конференц-комнаты");
        obj = new widgets.checkbox(card, {single: true, id: 'wait_marked', value: false}, "Ожидать ведущего", "Ожидать пока <i>ведущий</i> участник не подключится к конференц-комнате, проигрывать при этом музыку на ожидании.");
        obj = new widgets.checkbox(card, {single: true, id: 'end_marked', value: false}, "Выход без ведущего участника", "Все участники, имеющие данный параметр профиля, будут выкинуты из конференции, когда её покинет последний <i>ведущий</i> участник.");
        obj = new widgets.checkbox(card, {single: true, id: 'dsp_drop_silence', value: false}, "Подавлять тишину", "Автоматически определяет наличие тишины в линии и подавляет аудио поток от участника конференции.<br>Положительно сказывается на производительности сервера и на качестве связи при большом количестве участников.");
        obj = new widgets.input(card, {id: 'dsp_talking_threshold', pattern: '[0-9]*'}, "Порог определения разговора", {caption: "Порог определения разговора (в миллисекундах)", text: "Определяет задержку «антидребезга» для создания события начала разговора. Если в течение указанного времени регистрируется громкость аудиопотока <i>более</i> половины допустимой амплитуды, считается, что такой участник разговаривает."});
        obj = new widgets.input(card, {id: 'dsp_silence_threshold', pattern: '[0-9]*'}, "Порог определения тишины", {caption: "Порог определения тишины (в миллисекундах)", text: "Определяет задержку «антидребезга» для создания события окончания разговора. Если в течение указанного времени регистрируется громкость аудиопотока <i>менее</i> половины допустимой амплитуды, считается, что такой участник прекратил говорить."});
        obj = new widgets.checkbox(card, {single: true, id: 'talk_detection_events', value: false}, "Уведомлять о факте разговора абонентом", "Регистрирует события начала и окончания разговора от участника конференц-комнаты.<br>Необходимо для индикации разговора в управлении проводимой конференцией");
        obj = new widgets.checkbox(card, {single: true, id: 'denoise', value: false}, "Включить шумодав");
        obj = new widgets.checkbox(card, {single: true, id: 'jitterbuffer', value: false}, "Использовать буферизацию аудио-потока", "Буферизация аудио-потока подходит для абонентов с плохим качеством связи, однако порождает задержку или эхо, слышимое другими участникам конференц-комнаты");
        obj = new widgets.checkbox(card, {single: true, id: 'announce_join_leave', value: false}, "Анонсировать имя участникам конференции");
        obj = new widgets.checkbox(card, {single: true, id: 'announce_join_leave_review', value: false}, "Запрашивать имя участника у абонента", "Позволяет абоненту указать своё имя для последующего озвучивания другим участникам конференции");
        obj = new widgets.checkbox(card, {single: true, id: 'dtmf_passthrough', value: false}, "Передавать нажатия клавиш", "Позволяет передавать сигнализацию DTMF напрямую в конференц-комнату, минуя обработку меню пользователя.<br>Используется при объединении нескольких систем селекторной/конференц связи.");
        obj = new widgets.input(card, {id: 'timeout', pattern: '[0-9]*'}, "Таймаут участия в конференции", "Позволяет задать максимальное время присутствия в конференции");
        obj = new widgets.input(card, {id: 'pin', pattern: '[0-9]*'}, "Пин-код для доступа к конференциям", "Позволяет задать общий пин-код, ограничивающий пользователям с данным профилем возможность подключаться к конференц-комнатам. Обычно используется для профиля «По умолчанию» для повышения безопасности конференц-комнат.");
        obj = new widgets.select(card, {id: 'announcement', value: sound_data, clean: true, search: true}, "Произвольное звуковое приветствие");
        card.hide();
        updateUserProfiles();
      })
      </script>
    <?php
  }

  public function render() {
    ?>
        <input type="password" hidden/>
    <?php
  }

}

?>