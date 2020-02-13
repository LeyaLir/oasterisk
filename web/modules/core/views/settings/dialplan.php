<?php

namespace core;

class DialplanSettings extends ViewModule {

  public static $dialplan = null;

  public static function init() {
    if(!isset(self::$dialplan)) {
      self::$dialplan = getModuleByClass('core\Dialplan');
    }
  }

  public static function getLocation() {
    return 'settings/dialplan';
  }

  public static function getMenu() {
    return array("Диалплан", 8, "oi oi-script");
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('dialplan_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public static function getZoneInfo() {
    $result = array();
    $result['zoneClass'] = 'dialplan_context';
    $result['getObjects'] = function () {
                              self::init();
                              return self::$dialplan->getContexts();
                            };
    return $result;
  }


  public function json() {
    self::init();
    $result = self::$dialplan->json();
    return $result;
  }

  public function scripts() {
    self::init();
    global $location;
    ?>
    <script>
      var context_id='<?php echo @$_GET['id']; ?>';
    <?php
    self::$dialplan->scripts();
    ?>

      function updateContexts() {
        $.getJSON('/<?=$location?>',{json: 'context-list'}).done(function(data) {
          var hasactive=false;
          var items=[];
          if(data.contexts.length) {
            for(var i = 0; i < data.contexts.length; i++) {
              if(data.contexts[i].id==context_id) hasactive=true;
              if(data.contexts[i].title=='') {
                data.contexts[i].title=data.contexts[i].id;
              }
              items.push({id: data.contexts[i].id, title: data.contexts[i].title, active: data.contexts[i].id==context_id});
            }
          };
          rightsidebar_set('#sidebarRightCollapse', items);
          if(!hasactive) {
            var content=$('#content');
            content.addClass('invisible');
            window.history.pushState(context_id, $('title').html(), '/<?=$location?>');
            context_id='';
            rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
            sidebar_apply(null);
            if(data.contexts.length>0) loadContext(data.contexts[0].id);
          } else {
            loadContext(context_id);
          }
        });
      }

      function loadContext(acontext) {
        var content=$('#content');
        var context=null;
        if(content.find('>div').length) {
          context=content.find('>div').get(0).widget;
        } else {
          context=new widgets.context(content.get(0));
        }
        context.load(acontext, function(data) {
          rightsidebar_activate('#sidebarRightCollapse', acontext);
          rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
          sidebar_apply(sbapply);
          context_id=data.context.id;
          window.history.pushState(context_id, $('title').html(), '/<?=$location?>?id='+context_id);
          content.removeClass('invisible');
          content.parent().find('#context-id').val(data.context.id);
          content.parent().find('#context-title').val(data.context.title);
<?php
  if(!self::checkPriv('dialplan_writer')) {
?>
          content.parent().find('input').prop('disabled', true);
<?php
  }
?>
        });
      }

      function addContext() {
        var content=$('#content');
        var context=null;
        if(content.find('>div').length) {
          context=content.find('>div').get(0).widget;
        } else {
          context=new widgets.context(content.get(0));
        }
        context.setValue();
        rightsidebar_activate('#sidebarRightCollapse', null);
        rightsidebar_init('#sidebarRightCollapse', null, null, sbselect);
        sidebar_apply(sbapply);
        context_id='';
        window.history.pushState(context_id, $('title').html(), '/<?=$location?>?id='+context_id);
        content.removeClass('invisible');
        content.parent().find('#context-id').val('new-context');
        content.parent().find('#context-title').val('Новый контекст');
      }

      function loadContext(acontext) {
        var content=$('#content');
        var context=null;
        if(content.find('>div').length) {
          context=content.find('>div').get(0).widget;
        } else {
          context=new widgets.context(content.get(0));
        }
        context.load(acontext, function(data) {
          rightsidebar_activate('#sidebarRightCollapse', acontext);
          rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
          sidebar_apply(sbapply);
          context_id=data.context.id;
          window.history.pushState(context_id, $('title').html(), '/<?=$location?>?id='+context_id);
          content.removeClass('invisible');
          content.parent().find('#context-id').val(data.context.id);
          content.parent().find('#context-title').val(data.context.title);
<?php
  if(!self::checkPriv('dialplan_writer')) {
?>
          content.parent().find('input').prop('disabled', true);
<?php
  }
?>
        });
      }

      function sendContext() {
        var data = {};
        var props=$('#content').parent();
        data.oldcontext = context_id;
        data.context = props.find('#context-id').val();
        data.title = props.find('#context-title').val();
        data.extents = JSON.stringify(props.find('#content > div').get(0).widget.getValue().extents);
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=context-set', dataType: 'json', data: data}).done(function(data) {
          if(data.success) {
            showalert('success','Конфигурация модулей успешно сохранена');
            updateContexts();
          } else {
            showalert('danger','Не удалось сохранить конфигурацию модулей');
          }
        });
      }


      function sbselect(e, item) {
        loadContext(item);
      }
            
<?php
  if(self::checkPriv('dialplan_writer')) {
?>

      function sbadd(e) {
        addContext();
      }

      function sbapply(e) {
        sendContext();
      }
         
      function sbdel(e) {
        removeContext();
      }

<?php
  } else {
?>

    var sbadd=null;
    var sbapply=null;
    var sbdel=null;

<?php
  }
?>

      $(function() {
        var items=[];
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();

        rightsidebar_set('#sidebarRightCollapse', items);
        rightsidebar_init('#sidebarRightCollapse', null, sbadd, sbselect);
        sidebar_apply(null);
        updateContexts();
      });
    </script>
    <?php
  }

  public function render() {
    self::init();
    ?>
         <div class="form-group row">
          <label for="context-title" class="col form-label">Отображаемое имя
           <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Отображаемое имя" data-content="Наименование контекста, отображаемое в графическом интерфейсе<br>Если указано пустое значение - используется <i>«Идентификатор контекста»</i>" data-trigger='hover' data-html=true>?</span>
          </label>
          <div class="col-12 col-md-7">
           <input class="form-control" type="text" value="" id="context-title">
          </div>
         </div>
         <div class="form-group row">
          <label for="context-id" class="col form-label">Идентификатор контекста
           <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Идентификатор контекста" data-content="Внутренний идентификатор контекста логики работы коллцентра" data-trigger='hover' data-html=true>?</span>
          </label>
          <div class="col-12 col-md-7">
           <input class="form-control" type="text" value="" id="context-id">
          </div>
         </div>
       <div class="form-row" id='content'>
       </div>
    <?php
  }

}

?>