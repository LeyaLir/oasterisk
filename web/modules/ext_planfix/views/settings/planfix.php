<?php

namespace ext_planfix\views\settings\planfix;

class Module {

  /**
  * Регистрирует модуль в структуре проекта.<br>
  * Путь доступа: settings/integration/planfix<br>
  * Меню "Планфикс™"<br>
  * Без пространства имен
  */
  public function register() {
    $result = array("path" => 'settings/integration/planfix', "menu" => array("ПланФикс™", 1, "oi oi-flag"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = true;
    $result &= in_array('settings_reader', $permissions['privs']);
    $result &= checkLicense('oasterisk-planfix');
    return $result;
  }

  public function json() {
    global $permissions;
    $result = array();
    switch($_GET['json']) {
      case "get-config": {
        $profle = array();
        $reader = new \Piwik\Ini\ExtenReader();
        $data = $reader->readFile('/etc/asterisk/manager.conf');
        $comments = $reader->readComments('/etc/asterisk/manager.conf');
        $result['users']=array();
        foreach($data as $k => $v) {
          if(isset($v[';secret'])) { 
            $profile['id'] = $k;
            $profile['title'] = isset($comments[$k][';title'])?$comments[$k][';title']:$k;
            $result['users'][]=$profile;
          }
        }
        $dialplan=getModuleByNameSpace('core/dialplan');
        $result['contexts']=array();
        foreach($dialplan->getContexts() as $v) {
          $result['contexts'][] = array('id' => $v['id'], 'title' => $v['title']);
        }
        $result['user']=getDB('integration/planfix','user');
        $result['userpwd']=getDB('integration/planfix','userpwd');
        $result['callcontext']=getDB('integration/planfix','context');
        $result['extsimple']=(getDB('integration/planfix','simplemap')!='0');
        $result['extnum']=new \stdClass();
        $extcount=getDB('integration/planfix','mapcount');
        for($i=0; $i<$extcount; $i++) {
          $key=rawurldecode(getDB('integration/planfix','mapkey'.$i));
          $value=rawurldecode(getDB('integration/planfix','mapval'.$i));
          $result['extnum']->$key=$value;
        }
        $result['localurl']=getDB('integration/planfix','localurl');
        $result['sipdomain']=getDB('integration/planfix','domain');
        if($result['sipdomain']=='') $result['sipdomain']=$_SERVER['SERVER_NAME'];
        $result['planfixapi']=getDB('integration/planfix','apiurl');
        if($result['planfixapi']=='') $result['planfixapi']='https://пользователь.planfix.ru/tel/api';
        $result['planfixtoken']=getDB('integration/planfix','token');
        $result['localtoken']=getDB('integration/planfix','localtoken');
        if($result['localtoken']=='') {
          $result['localtoken']=sha1(random_bytes(4096));
          setDB('integration/planfix','localtoken',$result['localtoken']);
        }
      } break;
      case "set-config": {
        setDB('integration/planfix','user',$_POST['user']);
        setDB('integration/planfix','userpwd',$_POST['userpwd']);
        setDB('integration/planfix','context',$_POST['callcontext']);
        setDB('integration/planfix','simplemap', ($_POST['extsimple']=='true')?'1':'0');
        $extnum=json_decode($_POST['extnum']);
        setDB('integration/planfix','mapcount',count($extnum));
        $i=0;
        foreach($extnum as $k => $v) {
          setDB('integration/planfix','mapkey'.$i,rawurldecode($k));
          setDB('integration/planfix','mapval'.$i,rawurldecode($v));
          $i++;
        }
        setDB('integration/planfix','localurl',$_POST['localurl']);
        setDB('integration/planfix','domain',$_POST['sipdomain']);
        setDB('integration/planfix','apiurl',$_POST['planfixapi']);
        setDB('integration/planfix','token',$_POST['planfixtoken']);
      } break;
      case "get-passwd": {
        if(in_array('security_reader', $permissions['privs'])) {
          $reader = new \Piwik\Ini\ExtenReader();
          $data = $reader->readFile('/etc/asterisk/manager.conf');
          if(isset($data[$_GET['user']][';secret'])) {
            $result['passwd'][]=$data[$_GET['user']][';secret'];
          }
        }
      }
    }
    return $result;
  }

  public function scripts() {
    global $permissions;
    global $location;
    ?>
    <script>
      var mapsimple={};
      var mapfull={};

      function updateConfig() {
        var props=$('#config-data');
        $.getJSON('/<?=$location?>',{json: 'get-config'}).done(function(data) {
          sidebar_apply(sbapply);
          var user = props.find('#ami-user');
          user.html('');
          for(var i=0; i<data.users.length; i++) {
            user.append('<option value="'+data.users[i].id+'">'+data.users[i].title+'</option>');
          }
          user.val(data.user);
          props.find('#ami-passwd').val(data.userpwd);
          var context = props.find('#call-context');
          context.html('');
          for(var i=0; i<data.contexts.length; i++) {
            context.append('<option value="'+data.contexts[i].id+'">'+data.contexts[i].title+'</option>');
          }
          context.val(data.callcontext);
          props.find('#call-domain').val(data.sipdomain);
          props.find('#planfix-api').val(data.planfixapi);
          props.find('#planfix-token').val(data.planfixtoken);
          props.find('#local-token').val(data.localtoken);
          $(props.find('#simpleprocess input').get(data.extsimple?0:1)).parent().button('toggle');
          mapsimple={};
          mapfull={};
          fillmaplist(data.extsimple,data.extnum);
          createLocalLink();
        });
      }

      function sendConfig() {
        var data = {};
        var props=$('#config-data');
        data.user = props.find('#ami-user').val();
        data.userpwd = props.find('#ami-passwd').val();
        data.callcontext = props.find('#call-context').val();
        data.sipdomain = props.find('#call-domain').val();
        data.planfixapi = props.find('#planfix-api').val();
        data.planfixtoken = props.find('#planfix-token').val();
        data.localtoken = props.find('#local-token').val();
        data.extsimple = props.find('#simpleprocess input').get(0).checked;
        data.extnum=JSON.stringify(readMapList('#maplist'));
        data.localurl='https://'+window.location.host;
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=set-config', dataType: 'json', data: data}).done(function(data) {
          showalert('success','Настройки успешно сохранены');
          updateConfig();
        });
      }

      function fillmaplist(extsimple, extnum) {
          var maplist = $('#maplist');
          maplist.html('');
          for(var keys in extnum) {
            addentry(extsimple, maplist.get(0), keys, extnum[keys]);
          }
          addentry(extsimple, maplist.get(0));
      }

      function simpletoggle() {
        var extsimple=$('#simpleprocess input').get(0).checked;
        if(extsimple) {
          mapfull=readMapList('#maplist');
          fillmaplist(extsimple, mapsimple);
        } else {
          mapsimple=readMapList('#maplist');
          fillmaplist(extsimple, mapfull);
        }
      }

      function createLocalLink() {
        var localapi=$('#local-api');
        var user=$('#ami-user');
        var userpass=$('#ami-passwd');
        localapi.val('https://'+window.location.host+'/integration?json=run&run=planfix&login='+user.val()+'&passwd='+userpass.val());
      }

      function readMapList(sender) {
        var result = {};
        $(sender).find('>div').each(function(i, entry) {
          var inputs = entry.querySelectorAll('input');
          if(inputs[0].value!='') result[inputs[0].value]=inputs[1].value;
        });
        return result;
      }

      function addentry(issimple,list,key,value) {
        var node = $('<div class="form-group row mb-0"><div class="form-group col-xs-12 col-md-6 mb-0"><small class="form-text text-muted">Количество цифр</small><input class="form-control" type="text" onInput="checkmap(this)"></div><div class="form-group col-xs-12 col-md-6 mb-0"><small class="form-text text-muted">Префикс</small><input class="form-control" type="text" onInput="checkmap(this)"></div></div>');
        node.appendTo($(list));
        var inputs = node.find('input');
        var small = node.find('small');
        if(typeof key != 'undefined') inputs.get(0).value=key;
        if(typeof value != 'undefined') inputs.get(1).value=value;
        if(!issimple) {
          var small = node.find('small');
          small.get(0).innerHTML='Выражение';
          small.get(1).innerHTML='Замена';
        }
      }

      function checkmap(obj) {
        var node=obj.parentNode.parentNode;
        var inputs=node.querySelectorAll('input');
        if((inputs[0].value=='')&&(inputs[1].value=='')&&(node.nextSibling!=null)) {
          var prev=node.previousElementSibling;
          if(prev==null) prev=node.nextElementSibling;
          $(node).remove();
          if(prev!=null) prev.querySelector('input').focus();
        } else if(node.nextSibling==null) {
          addentry($('#simpleprocess input').get(0).checked,node.parentNode);
        }
      }
 
      function copytext(obj) {
        var input=obj.parentNode.previousElementSibling;
        input.select();
        document.execCommand('copy');
        input.setSelectionRange(0,0);
        showalert('success','Текст был скопирован в буфер обмена');
      }
 
<?php
  if(in_array('settings_writer', $permissions['privs'])) {
?>

      function sbapply(e) {
        sendConfig();
      }

<?php
  } else {
?>

    var sbapply=null;

<?php
  }
?>

<?php
  if(in_array('security_reader', $permissions['privs'])) {
?>
      function getPasswd() {
        var props=$('#config-data');
        $.getJSON('/<?=$location?>',{json: 'get-passwd', user: props.find('#ami-user').val()}).done(function(data) {
          props.find('#ami-passwd').val(data.passwd);
          createLocalLink();
        });
      }
<?php
  } else {
?>
      function getPasswd() {
         createLocalLink();
      }
<?php
  }
?>

      $(function () {
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();

        orderList('#maplist', null, '>*');
        sidebar_apply(null);
        updateConfig();
      });
    </script>
    <?php
  }

  public function render() {
    ?>
<div class="row" id='config-data'>
 <div class="col-sm-12 pb-3">
  <div class="card">
   <div class="card-header">
    Общие параметры
   </div>
   <div class="card-body row">
    <div class="col-xs-12 col-xl-6">
    <div class="form-group row">
     <label for="ami-user" class="col form-label">Учетная запись для исходящих вызовов</label>
     <div class="input-group col-12 col-md-7">
      <select class="custom-select col-12" id="ami-user" onChange="getPasswd();">
      </select>
     </div>
    </div>
    <div class="form-group row">
     <label for="ami-passwd" class="col form-label">Пароль учетной записи для исходящих вызовов</label>
     <div class="col-12 col-md-7">
      <input class="form-control" id="ami-passwd" type="password" onInput="createLocalLink();">
     </div>
    </div>
    <div class="form-group row">
     <label for="call-context" class="col form-label">Контекст для исходящих вызовов</label>
     <div class="input-group col-12 col-md-7">
      <select class="custom-select col-12" id="call-context">
      </select>
     </div>
    </div>
    <div class="form-group row">
     <label for="call-domain" class="col form-label">SIP домен</label>
     <div class="col-12 col-md-7">
      <input class="form-control" id="call-domain">
     </div>
    </div>
    </div>
    <div class="col-xs-12 col-xl-6">
     <div class="form-group row">
      <label for="simpleprocess" class="col form-label">Режим обработки номеров
       <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Режим обработки номеров" data-content="<b>«Простой фильтр»</b> — добавляет префикс к заданному количеству цифр, а так же преобразует стандартные последовательности <i>00*</i>, <i>810*</i>, <i>8*</i> и <i>7*</i> к форме <i>+(код страны)(код региона)(номер)</i><br><b>«Поиск и замена»</b> — осуществляет поиск регулярного выражения и замену номера на соответствующее значение. Используется синтаксис:<br>&nbsp;<b>^</b> — Начало номера<br>&nbsp;<b>$</b> — Конец номера<br>&nbsp;<b>[]</b> — набор символов<br>&nbsp;<b>*</b> — ноль или более символов<br>&nbsp;<b>+</b> — один или более символов<br>&nbsp;<b>{n}</b> — n символов<br>&nbsp;<b>{n,}</b> — n или более символов<br>&nbsp;<b>{,n}</b> — от нуля до n символов<br>&nbsp;<b>{n,m}</b> — от n до m символов<br>&nbsp;<b>()</b> — выделить группу<br>&nbsp;<b>|</b> — логическое ИЛИ<br><br>Для замены используется подстановка вида <b>$n</b> или <b>\n</b>, где <i>n</i> - номер группы, обозначенный круглыми скобками, <i>n = 0</i> подставляет весь номер" data-trigger='hover' data-html=true>?</span>
      </label>
      <div class="col-12 col-md-7 text-center">
       <div id='simpleprocess' class="btn-group btn-group-toggle" data-toggle="buttons"><label class="btn btn-secondary active"><input type="radio" checked name="options" autocomplete="off" onChange="simpletoggle()">Простой фильтр</label><label class="btn btn-secondary"><input type="radio" name="options" autocomplete="off" onChange="simpletoggle()">Поиск и замена</label></div>
      </div>
     </div>
     <div class="form-group row mb-0">
      <div class="col-12">
       <div class="card pl-3 pr-3 pb-3" id='maplist'>
       </div>
      </div>
     </div>
    </div>
   </div>
  </div>
 </div>
 <div class="col-sm-12 col-md-6 pb-3">
  <div class="card">
   <div class="card-header">
    Из ПланФикс
   </div>
   <div class="card-body">
    <div class="form-group row">
     <label for="planfix-api" class="col form-label">Адрес для принятия запросов</label>
     <div class="col-12 col-md-7">
      <input class="form-control" id="planfix-api">
     </div>
    </div>
    <div class="form-group row">
     <label for="planfix-token" class="col form-label">Ключ авторизации ПланФикса</label>
     <div class="col-12 col-md-7">
      <input class="form-control" id="planfix-token">
     </div>
    </div>
   </div>
  </div>
 </div>
 <div class="col-sm-12 col-md-6 pb-3">
  <div class="card">
   <div class="card-header">
    Для ПланФикс
   </div>
   <div class="card-body">
    <div class="form-group row">
     <label for="local-api" class="col form-label">Адрес АТС</label>
     <div class="input-group col-12 col-md-7">
      <input class="form-control" id="local-api" style="pointer-events: none;">
      <div class="input-group-append">
       <button class="btn btn-light text-dark" type="button" onClick='copytext(this);'><span class="oi oi-clipboard"></span></button>
      </div>
     </div>
    </div>
    <div class="form-group row">
     <label for="local-token" class="col form-label">Ключ авторизации АТС</label>
     <div class="input-group col-12 col-md-7">
      <input class="form-control" id="local-token" style="pointer-events: none;">
      <div class="input-group-append">
       <button class="btn btn-light text-dark" type="button" onClick='copytext(this);'><span class="oi oi-clipboard"></span></button>
      </div>
     </div>
    </div>
   </div>
  </div>
 </div>
</div>
<?php
  }

}

?>