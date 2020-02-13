<?php

namespace confbridge;

class MenuSettings extends \core\ViewModule {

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
    return 'settings/roomprofiles/menu';
  }

  public static function getMenu() {
    return array('Профили меню', 3, "oi oi-menu");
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
                                if(isset($v['type'])&&($v['type']=='menu')) {
                                  $profile=array();
                                  $profile['id'] = $k;
                                  $profile['text'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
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
    $zonesmodule=getModuleByClass('core\SecZones');
    if($zonesmodule) $zonesmodule->getCurrentSeczones();
    $result = array();
    switch($_GET['json']) {
      case "menu-profiles": {
        $result['profiles'] = array();
        $profiles=self::getObjects();
        foreach($profiles as $profile) {
          if(self::checkEffectivePriv('confbridge_profile', $profile['id'], 'settings_reader')) $result['profiles'][]=array('id' => $profile['id'], 'title' => $profile['text']);
        }
      } break;
      case "menu-profile": {
        if(isset($_GET['menu'])&&self::checkEffectivePriv('confbridge_profile', $_GET['menu'], 'settings_reader')) {
          $profile = array();
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          $comments = $reader->readComments('/etc/asterisk/confbridge.conf');
          if(isset($data[$_GET['menu']])) {
            $k = $_GET['menu'];
            $v = $data[$k];
            if(isset($v['type'])&&($v['type']=='menu')) {
              $profile['id'] = $k;
              $profile['title'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
              $profile['actions'] = array();
              foreach($v as $dtmf => $action) {
                $data='';
                if(preg_match('/(.*)\((.*)\)/',$action,$match)) {
                  $action=$match[1];
                  $data=$match[2];
                }
                if($dtmf!='type') $profile['actions'][] = array('dtmf' => $dtmf, 'action' => $action, 'data' => $data);
              }
              if($zonesmodule&&empty($permissions['zones'])) {
                $profile['zones']=$zonesmodule->getObjectSeczones('confbridge_profile', $k);
              }
              $profile['readonly']=!self::checkEffectivePriv('confbridge_profile', $k, 'settings_writer');
              $result=$profile;
            }
          }
        }
      } break;
      case "set-menu-profile": {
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
            if($zonesmodule&&empty($permissions['zones'])) {
              foreach($zonesmodule->getObjectSeczones('confbridge_profile', $_GET['orig_id']) as $zone) {
                 $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['orig_id']);
              }
            }
            if(isset($data[$_GET['orig_id']]))
              unset($data[$_GET['orig_id']]);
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
          }
          $data[$_GET['id']]=array();
          if(getModuleByPath('settings/security/seczones')&&($zonesmodule&&!self::checkZones())) {
            $zones = $zonesmodule->getObjectSeczones('confbridge_profile', $_GET['id']);
            foreach($zones as $zone) {
              $zonesmodule->removeSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
            }
            if(isset($_GET['zones'])) foreach($_GET['zones'] as $zone) {
              $zonesmodule->addSeczoneObject($zone, 'confbridge_profile', $_GET['id']);
            }
          }
          self::setSectionValue($data, $_GET['id'], 'type', 'menu');
          foreach($_GET['actions'] as $action) {
            if($action['data']!='') {
              self::setSectionValue($data, $_GET['id'], $action['dtmf'], $action['action'].'('.$action['data'].')');
            } else {
              self::setSectionValue($data, $_GET['id'], $action['dtmf'], $action['action']);
            }
          }
          $comments[$_GET['id']][';title'] = $_GET['title'];
          $writer->comments=$comments;
          file_put_contents('/etc/asterisk/confbridge.conf', $writer->writeToString($data));
          $confmodule = new \confbridge\ConfbridgeModule();
          if($confmodule&&$confmodule->configReload()) {
            $result['profile_id']=$_GET['id'];
          }
        }
      } break;
      case "remove-menu-profile": {
        if(isset($_GET['id'])&&self::checkEffectivePriv('confbridge_profile', $_GET['id'], 'settings_writer')) {
          $result['profile_id']='';
          $reader = new \IniReader();
          $data = $reader->readFile('/etc/asterisk/confbridge.conf');
          if(isset($data[$_GET['id']])) {
            $v = $data[$_GET['id']];
            if(isset($v['type'])&&($v['type']=='menu')) {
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
      widgets.confmenu=class confmenuWidget extends baseWidget {
        constructor(parent, data, label, hint) {
          super(parent,data,label,hint);
          this.node = document.createElement('div');
          this.node.widget = this;
          this.node.className='form-group row';
          if(this.label) {
            this.label.className = 'col-12 form-label';
            this.node.appendChild(this.label);
          }
          this.context_data=[];
          this.sound_data=[];
          this.sound_select = {theme: "bootstrap", minimumInputLength: 1, ajax: {
              transport: function(params, success, failure) {
                // fitering if params.data.q available
                var items = [];
                if (params.data && params.data.q) {
                  items = this.sender.sound_data.filter(function(item) {
                      return new RegExp(params.data.q, 'i').test(item.text);
                  });
                }
                var promise = new Promise(function(resolve, reject) {
                  resolve({results: items});
                });
                promise.then(success);
                promise.catch(failure);
              },
              sender: this
            },
            dropdownAutoWidth: true,
          };
          this.context_select = {theme: "bootstrap", minimumInputLength: 1, ajax: {
              transport: function(params, success, failure) {
                // fitering if params.data.q available
                var items = [];
                if (params.data && params.data.q) {
                  items = this.sender.context_data.filter(function(item) {
                      var res1 = new RegExp(params.data.q, 'i').test(item.id);
                      var res2 = new RegExp(params.data.q, 'i').test(item.text);
                      return res1 || res2;
                  });
                }
                var promise = new Promise(function(resolve, reject) {
                  resolve({results: items});
                });
                promise.then(success);
                promise.catch(failure);
              },
              sender: this
            },
            dropdownAutoWidth: true,
          };
          this.content = document.createElement('div');
          this.content.className='form-group col-12';
          this.node.appendChild(this.content);
          this.inputlabel = document.createElement('label');
          this.inputlabel.className='col-12 form-label';
          this.inputlabel.textContent=_('newmenuentry',"Новый пункт меню");
          this.node.appendChild(this.inputlabel);
          this.inputdiv = this.createMenuAction('#', 'no_op', '');
          this.inputdiv.classList.add('col-12');
          this.inputdiv.widget=this;
          this.inputdiv.btn.textContent='+';
          this.inputdiv.btn.onclick=this.newMenuAction;
          this.node.appendChild(this.inputdiv);
          this.setParent(parent);
          this.inputdiv.select.onchange({target: this.inputdiv.select});
          if((typeof data != 'undefined') && data ) this.setValue(data);
        }
        inputKeypress(sender) {
          var BACKSPACE = 8;
          var DELETE = 46;
          var TAB = 9;
          var LEFT = 37 ;
          var UP = 38 ;
          var RIGHT = 39 ;
          var DOWN = 40 ;
          var END = 35 ;
          var HOME = 35 ;
          var result = false;
          // Checking backspace and delete  
          if(sender.keyCode == BACKSPACE || sender.keyCode == DELETE || sender.keyCode == TAB 
              || sender.keyCode == LEFT || sender.keyCode == UP || sender.keyCode == RIGHT || sender.keyCode == DOWN)  {
              result = true;
          }
          if(sender.target.pattern) {
            var expr=RegExp('^'+sender.target.pattern+'$','g');
            result = expr.test(sender.target.value.substr(0,sender.target.selectionStart)+sender.key+sender.target.value.substr(sender.target.selectionEnd));
          } else result = true;
          return result;
        }
        createMenuAction(dtmf, action, data) {
          var inputdiv = document.createElement('div');
          inputdiv.className = 'input-group';
          inputdiv.input = document.createElement('input');
          inputdiv.input.type='text';
          inputdiv.input.className='form-control col-2';
          inputdiv.input.pattern='[#*0-9A-D]+';
          inputdiv.input.value=dtmf;
          inputdiv.input.widget=this;
          inputdiv.input.entry=inputdiv;
          inputdiv.input.onkeypress=this.inputKeypress;
          inputdiv.appendChild(inputdiv.input);
          inputdiv.select = document.createElement('select');
          inputdiv.select.className='custom-select col';
          inputdiv.select.onchange=this.selectMenuAction;
          inputdiv.select.widget=this;
          inputdiv.select.entry=inputdiv;
          var options=[
                  {id: 'playback', text: 'Проиграть и выйти'},
                  {id: 'playback_and_continue', text: 'Проиграть и продолжить'},
                  {id: 'toggle_mute', text: 'Включить/Выключить микрофон'},
                  {id: 'no_op', text: 'Ничего не делать'},
                  {id: 'decrease_listening_volume', text: 'Уменьшить громкость'},
                  {id: 'increase_listening_volume', text: 'Увеличить громкость'},
                  {id: 'reset_listening_volume', text: 'Сбросить громкость'},
                  {id: 'decrease_talking_volume', text: 'Уменьшить громкость микрофона'},
                  {id: 'increase_talking_volume', text: 'Увеличить громкость микрофона'},
                  {id: 'reset_talking_volume', text: 'Сбросить громкость микрофона'},
                  {id: 'dialplan_exec', text: 'Выполнить диалплан'},
                  {id: 'leave_conference', text: 'Покинуть конференц-комнату'},
                  {id: 'set_as_single_video_src', text: 'Стать единственным источником видео'},
                  {id: 'release_as_single_video_src', text: 'Перестать быть единственным источником видео'},
                  {id: 'participant_count', text: 'Узнать количество участников'},
                  {id: 'admin_kick_last', text: '•Выкинуть последнего участника'},
                  {id: 'admin_toggle_conference_lock', text: '•Заблокировать/Разблокировать конференцию'},
                  {id: 'admin_toggle_mute_participants', text: '•Отключить/Включить микрофоны участников'}
          ];
          for(var i=0; i<options.length; i++) {
            var item = document.createElement('option');
            item.value=options[i].id;
            item.textContent=options[i].text;
            inputdiv.select.appendChild(item);
          }
          inputdiv.appendChild(inputdiv.select);
          inputdiv.subhidden = document.createElement('span');
          inputdiv.subhidden.className='col-5 row';
          inputdiv.appendChild(inputdiv.subhidden);
          inputdiv.hiddendata = document.createElement('input');
          inputdiv.hiddendata.type='hidden';
          inputdiv.hiddendata.value=data;
          inputdiv.subhidden.appendChild(inputdiv.hiddendata);
          inputdiv.soundselect = document.createElement('select');
          inputdiv.soundselect.className='custom-select';
          inputdiv.subhidden.appendChild(inputdiv.soundselect);
          inputdiv.contextselect = document.createElement('select');
          inputdiv.contextselect.className='custom-select';
          inputdiv.subhidden.appendChild(inputdiv.contextselect);
          inputdiv.exten = document.createElement('input');
          inputdiv.exten.className='form-control';
          inputdiv.exten.type='text';
          inputdiv.exten.pattern='.+';
          inputdiv.exten.onkeypress=this.inputKeypress;
          inputdiv.subhidden.appendChild(inputdiv.exten);
          inputdiv.prio = document.createElement('input');
          inputdiv.prio.className='form-control';
          inputdiv.prio.type='text';
          inputdiv.prio.pattern='[0-9]+';
          inputdiv.prio.onkeypress=this.inputKeypress;
          inputdiv.subhidden.appendChild(inputdiv.prio);
          inputdiv.subbtn = document.createElement('span');
          inputdiv.subbtn.className='input-group-append';
          inputdiv.appendChild(inputdiv.subbtn);
          inputdiv.btn = document.createElement('button');
          inputdiv.btn.className='btn btn-secondary';
          inputdiv.btn.textContent='-';
          inputdiv.btn.onclick=this.removeMenuAction;
          inputdiv.btn.widget=this;
          inputdiv.btn.entry=inputdiv;
          inputdiv.subbtn.appendChild(inputdiv.btn);
          inputdiv.select.value=action;
          return inputdiv;
        }
        getMenuAction(sender) {
          var actiondata = {dtmf: '', action: '', data: ''};
          actiondata.dtmf = sender.input.value;
          actiondata.action = sender.select.value;
          switch(actiondata.action) {
            case "dialplan_exec": {
              actiondata.data = sender.contextselect.value+','+sender.exten.value+','+sender.prio.value;
            } break;
            case "playback":
            case "playback_and_continue": {
              actiondata.data = sender.soundselect.value;
            } break;
          }
          return actiondata;
        }
        removeMenuAction(sender) {
          var result = true;
          sender.target.entry.parentNode.removeChild(sender.target.entry);
          return false;
        }
        newMenuAction(sender) {
          var result = true;
          var data = sender.target.widget.getMenuAction(sender.target.entry);
          for(var i=0; i<sender.target.widget.content.childNodes.length; i++) {
            if(sender.target.widget.content.childNodes[i].input.value==data.dtmf) return false;
          }
          var entry=sender.target.widget.createMenuAction(data.dtmf, data.action, data.data);
          entry.widget=sender.target.widget;
          sender.target.widget.content.appendChild(entry);
          entry.select.onchange({target: entry.select});
          return result;
        }
        selectMenuAction(sender) {
          var result = true;
          var entry=sender.target.entry;
          var action=sender.target.value;
          switch(action) {
            case "dialplan_exec": {
              entry.soundselect.style.display='none';
              $(entry.soundselect).select2().next().hide();
              entry.contextselect.style.width='50%';
              entry.contextselect.style.display=null;
              $(entry.contextselect).select2(entry.widget.context_select).next().css('width', '50%').show();
              entry.exten.style.display=null;
              entry.exten.style.width='30%';
              entry.prio.style.display=null;
              entry.prio.style.width='20%';
              var list = entry.hiddendata.value.split(',',3);
              if(list[0]=='') list[0]='public';
              entry.contextselect.value=list[0];
              if(!entry.contextselect.value) {
                var j=findById(entry.widget.context_data, list[0]);
                var option = document.createElement('option');
                if(j==-1) {
                  option.innerText=list[0];
                  option.value=list[0];
                } else {
                  option.innerText=entry.widget.context_data[j].text;
                  option.value=entry.widget.context_data[j].id;
                }
                entry.contextselect.appendChild(option);
                entry.contextselect.value=list[0];
              }
              $(entry.contextselect).trigger('change');
              entry.exten.value=(list.length>1)?list[1]:'s';
              entry.prio.value=(list.length>2)?list[2]:'1';
              entry.subhidden.style.display=null;
            } break;
            case "playback":
            case "playback_and_continue": {
              entry.soundselect.style.display=null;
              entry.soundselect.style.width='100%';
              $(entry.soundselect).select2(entry.widget.sound_select).next().css('width', '100%').show();
              entry.contextselect.style.display='none';
              $(entry.contextselect).select2().next().hide();
              entry.exten.style.display='none';
              entry.prio.style.display='none';
              entry.soundselect.value=entry.hiddendata.value;
              if(!entry.soundselect.value) {
                var j=findById(entry.widget.sound_data, entry.hiddendata.value);
                var option = document.createElement('option');
                if(j==-1) {
                  option.innerText=entry.hiddendata.value;
                  option.value=entry.hiddendata.value;
                } else {
                  option.innerText=entry.widget.sound_data[j].text;
                  option.value=entry.widget.sound_data[j].id;
                }
                entry.soundselect.appendChild(option);
                entry.soundselect.value=entry.hiddendata.value;
              }
              $(entry.soundselect).trigger('change');
              entry.subhidden.style.display=null;
            } break;
            default: {
              entry.subhidden.style.display='none';
            }
          }
          return false;
        }
        setValue(avalue) {
          if(typeof avalue == 'string') {
            avalue = {value: [avalue]};
          } else if((typeof avalue == 'object') && (avalue instanceof Array)) {
            avalue = {value: avalue};
          }
          if((typeof avalue.id == 'undefined')&&(this.content.id == '')) avalue.id='confmenu-'+Math.random().toString(36).replace(/[^a-z]+/g, '').substr(2);
          if(typeof avalue.id != 'undefined') {
            this.content.id=avalue.id;
            if(this.label) this.label.htmlFor=this.content.id;
          }
          if(typeof avalue.sound_data != 'undefined') {
            this.sound_data = avalue.sound_data;
          }
          if(typeof avalue.context_data != 'undefined') {
            this.context_data = avalue.context_data;
          }
          if(typeof avalue.value != 'undefined') {
            this.content.textContent='';
            for(var i=0; i<avalue.value.length; i++) {
              if(typeof avalue.value[i] == 'string') {
                var list=avalue.value[i].split('=');
                var data=[''];
                if(typeof list[1] != 'undefined') {
                  data=list[1].split('(');
                  if(typeof data[1] != 'undefined') data[1]=data[1].split(')')[0]; else data[1]='';
                  avalue.value[i]={dtmf: list[0], action: data[0], data: data[1]};
                }
              }
              var entry=this.createMenuAction(avalue.value[i].dtmf, avalue.value[i].action, avalue.value[i].data);
              entry.widget=this;
              this.content.appendChild(entry);
              entry.select.onchange({target: entry.select});
            }
          }
          return true;
        }
        disable() {
          var nodes = this.node.querySelectorAll('input');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=true;
          }
          nodes = this.node.querySelectorAll('select');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=true;
          }
          nodes = this.node.querySelectorAll('button');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=true;
          }
          return true;
        }
        disabled() {
          return this.inputdiv.btn.disabled;
        }
        enable() {
          var nodes = this.node.querySelectorAll('input');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=false;
          }
          nodes = this.node.querySelectorAll('select');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=false;
          }
          nodes = this.node.querySelectorAll('button');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=false;
          }
          return true;
        }
        getID() {
          return this.content.id;
        }
        getValue() {
          var result=[];
          for(var i=0; i<this.content.childNodes.length; i++) {
            result.push(this.getMenuAction(this.content.childNodes[i]));
          }
          return result;
        }
      }

      var card=null;
      var menu_profile_id='';
      function updateMenus() {
        $.getJSON('/<?=$location?>',{json: 'menu-profiles'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.profiles.length) {
            for(var i = 0; i < data.profiles.length; i++) {
              if(data.profiles[i].id==menu_profile_id) hasactive=true;
              items.push({id: data.profiles[i].id, title: (data.profiles[i].title!='')?data.profiles[i].title:data.profiles[i].id, active: data.profiles[i].id==menu_profile_id});
            }
          };
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            card.hide();
            window.history.pushState(menu_profile_id, $('title').html(), '/<?=$location?>');
            menu_profile_id='';
            sidebar_apply(null);
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            if(data.profiles.length>0) loadMenu(data.profiles[0].id);
          } else {
            sidebar_apply(sbapply);
            rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
            loadMenu(menu_profile_id);
          }
        });
      }

      function loadMenu(profile_id) {
        $.getJSON('/<?=$location?>',{json: 'menu-profile', menu: profile_id}).done(function(data) {
            if(data.id==profile_id) {
              menu_profile_id=data.id;
              rightsidebar_activate('#sidebarRightCollapse', menu_profile_id);
              rightsidebar_init('#sidebarRightCollapse', sbdel, sbadd, sbselect);
              data.name=data.id;
              data.desc=data.title;
              card.setValue(data);
              card.show();
              if(data.readonly) card.disable(); else card.enable();
              sidebar_apply(data.readonly?null:sbapply);
            }
        });
      }

      function sendMenuData() {
        var data = card.getValue();
        data.id = data.name;
        data.orig_id = menu_profile_id;
        data.title = data.desc;
        data.json='set-menu-profile';
        $.getJSON('/<?=$location?>', data).done(function(data) {
          if(data.profile_id[0]==';') {
            switch(data.profile_id) {
              case ";exists": showalert('danger','Профиль с таким идентификатором уже существует'); break;
            }
          } else {
            showalert('success','Профиль меню конференц-комнаты успешно изменен');
            menu_profile_id=data.profile_id;
            updateMenus();
          }
        });
      }

      function sendMenu() {
        var proceed = false;
        var data = card.getValue();
        data.orig_id = menu_profile_id;
        data.id = data.name;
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
              menu_profile_id='';
            }
            if(proceed) {
              sendMenuData();
            }
          });
        } else {
          proceed=true;
        }
        if(proceed) {
          sendMenuData();
        }
      }

      function addMenu() {
        menu_profile_id='';
        rightsidebar_activate('#sidebarRightCollapse', null);
        card.setValue({name: 'custom_menu', desc: 'Произвольное меню', actions: []});
        card.show();
        sidebar_apply(sbapply);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
      }

      function removeMenu() {
        showdialog('Удаление профиля','Вы уверены что действительно хотите удалить профиль меню участника?',"error",['Yes','No'],function(e) {
          if(e=='Yes') {
            var data = {};
            data.json = 'remove-menu-profile';
            data.id = menu_profile_id;
            $.getJSON('/<?=$location?>', data).done(function(data) {
              menu_profile_id='';
              updateMenus();
            });
          }
        });
      }

      function sbselect(e, item) {
        loadMenu(item);
      }

      function sbapply(e) {
        sendMenu();
      }

<?php
  if(self::checkPriv('settings_writer')) {
?>

      function sbadd(e) {
        addMenu();
      }

      function sbdel(e) {
        removeMenu();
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
        card = new widgets.section(rootcontent,null);
        obj = new widgets.input(card, {id: 'name', pattern: '[a-zA-Z0-9_-]+'}, "Идентификатор меню");
        obj = new widgets.input(card, {id: 'desc'}, "Наименование меню");
<?php
        if(getModuleByPath('settings/security/seczones')) {
          $zonesmodule=getModuleByClass('core\SecZones');
          if($zonesmodule) $zonesmodule->getCurrentSeczones();
          if($zonesmodule&&empty($permissions['zones'])) {
            printf('var values = [];');
            foreach($zonesmodule->getSeczones() as $zone => $name) {
              printf('values.push({id: "%s", text: "%s"});', $zone, $name);
            }
            printf('obj = new widgets.collection(card, {id: "zones", value: values}, "Зоны безопасности");');
          }
        }
?>
        obj = new widgets.confmenu(card, {id: 'actions', sound_data: sound_data, context_data: context_data}, "Пункты меню", "Укажите последовательность DTMF кодов для вызова пункта меню");
        card.hide();
        updateMenus();
      });
      </script>
    <?php
  }

  public function render() {
    ?>
    <?php
  }

}

?>