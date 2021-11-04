<!DOCTYPE html>
<html lang="ru">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html;charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="<?=fingerprint('/css/bootstrap.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/bootstrap-datetimepicker.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/bootstrap-colorpicker.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/select2.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/select2-bootstrap.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/open-iconic-bootstrap.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/gijgo/core.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/gijgo/checkbox.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/gijgo/datepicker.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/gijgo/tree.min.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/Chart.min.css')?>">
    <link rel="stylesheet" href="/?json=colorcss">
    <link rel="stylesheet" href="<?=fingerprint('/css/sidebar.css')?>">
    <link rel="stylesheet" href="<?=fingerprint('/css/dashboard.css')?>">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <!-- jQuery first, then Tether, then Bootstrap JS. -->
    <script src="<?=fingerprint('/js/core.js')?>"></script>
    <script src="<?=fingerprint('/js/jquery.min.js')?>"></script>
    <script src="<?=fingerprint('/js/tether.min.js')?>"></script>
    <script src="<?=fingerprint('/js/asterisk.js')?>"></script>
    <script src="<?=fingerprint('/js/widgets.js')?>"></script>
    <script>
      function changeViewMode(sender) {
        if(sender.classList.contains('active')) {
          setViewMode('basic');
        } else {
          setViewMode('advanced');
        }
      }
    </script>
    <title><?= $moduleclass::getMenu()->name ?></title>
      <?php
       $locmodules = array();
       $loc=explode('/',$location);
       $locpath=array_shift($loc);
       foreach($loc as $locpart) {
         $locpath.='/'.$locpart;
         $submodule = findModuleByPath($locpath);
         if($submodule) {
           $submoduleclass = $submodule->class;
           $submoduleobj =  new $submoduleclass();
           $locmodules[] = (object) array('path' => $submodule->path, 'module' => $submoduleobj);
         }
       }
      ?>
  </head>
  <body>
    <div class='alerts col-xs-12 col-sm-6 col-md-4 col-lg-3'></div>
     <nav class="navbar navbar-expand-sm navbar-dark fixed-top bg-dark justify-content-start">
      <span class="navbar-brand"><img class="inverted" src="/favicon.svg" width="25" height="25" alt="OAS'terisk"> OAS'terisk</span>
      <div class="navbar-expand d-flex" id="navbarsExampleDefault" style="flex-grow: 1;">
        <ul class="navbar-nav mr-auto">
          <?=getMainMenu()?>
        </ul>
        <div class="form-inline<?=(strpos($location, 'settings')!==0)?' d-none':''?>">
          <button id='viewmodebutton' class="btn btn-outline-light<?=($moduleclass::$user->getViewMode()=='basic')?'':(($moduleclass::$user->getViewMode()=='advanced')?' active':' d-none')?>" type="button" onClick="changeViewMode(this)"><span class="oi oi-excerpt"></span></button>
        </div>
        <ul class="navbar-nav mr-right">
          <li class="nav-item <?=(strpos($location, 'settings')===0)?' active':''?> <?=($moduleclass::hasWriteAccess())?'d-flex':'d-none'?>"><a id='settingsmenu' class='nav-link' href="/settings"><i class="oi oi-cog"></i></a></li>
          <li class="nav-item d-flex"><a class='nav-link' href="#" onClick="logout()"><i class="oi oi-account-logout"></i></a></li>
        </ul>
        <button class="navbar-toggler navbar-nav d-flex d-sm-none" style="right: 0.5rem; top: 0.5rem;" type="button" data-toggle="collapse" data-target="#sidebarCollapse" aria-controls="sidebarCollapse" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
      </div>
    </nav>

    <main role="main" class="d-flex align-items-stretch pt-4 mt-2">
     <div class="sidebar" id='sidebarCollapse'>
      <div class="container">
        <ul class="list-unstyled" id="lmenuaccordion">
            <?=getLeftMenu()?>
        </ul>
        <ul class="list-unstyled list-unstyled-bottom bg-dark d-none d-sm-block">
            <li><a onClick='leftsidebar_toggle(this);'><i class="oi oi-fullscreen-exit"  style="transform: rotate(90deg);"></i><span></span></a></li>
        </ul>
      </div>
     </div>
     <div class="mx-3 container-fluid position-relative">
      <input name="login" type="text" id="login" style="display: none;" value="" />
      <input name="password1" type="password" id="password1" style="display: none;" value="disable-pwd-mgr-1" />
      <input name="password2" type="password" id="password2" style="display: none;" value="disable-pwd-mgr-2" />
      <div id='root-content'>
      </div>
      <footer class='small'>
       <p>Copyright © 2019 — <a href='https://oas.su/' target='_blank'>«OAS» LLC</a>
      <?php
       $version = null;
       $path = $locmodules[count($locmodules)-1]->path;
       $locpath=dirname(__FILE__).'/modules/';
       $path = explode('/', substr($path, strlen($locpath)));
       foreach($path as $pathpart) {
         $locpath.=$pathpart.'/';
         if(file_exists($locpath.'version')) {
           $version = file_get_contents($locpath.'version');
         }
       }
       if($version!==null) {
         printf(" — version %s", $version);
       }
      ?>
       </p>
      </footer>
     </div>
    </main>

    <script src="<?=fingerprint('/js/popper.min.js')?>"></script>
    <script src="<?=fingerprint('/js/bootstrap.min.js')?>"></script>
    <script src="<?=fingerprint('/js/moment-with-locales.js')?>"></script>
    <script src="<?=fingerprint('/js/bootstrap-datetimepicker.js')?>"></script>
    <script src="<?=fingerprint('/js/bootstrap-colorpicker.min.js')?>"></script>
    <script src="<?=fingerprint('/js/select2.min.js')?>"></script>
    <script src="<?=fingerprint('/js/gijgo/core.min.js')?>"></script>
    <script src="<?=fingerprint('/js/gijgo/datepicker.min.js')?>"></script>
    <script src="<?=fingerprint('/js/gijgo/checkbox.min.js')?>"></script>
    <script src="<?=fingerprint('/js/gijgo/tree.min.js')?>"></script>
    <script src="<?=fingerprint('/js/Chart.min.js')?>"></script>
    <script src="<?=fingerprint('/js/chartjs-plugin-colorschemes.min.js')?>"></script>
    <script src="<?=fingerprint('/locales/select2.ru.js')?>"></script>
    <script src="<?=fingerprint('/js/ie10-viewport-bug-workaround.js')?>"></script>
    <script src="<?=fingerprint('/js/contextmenu.js')?>"></script>
    <script src="<?=fingerprint('/js/table2CSV.js')?>"></script>
    <script src="<?=fingerprint('/js/FileSaver.min.js')?>"></script>
    <script src="<?=fingerprint('/js/Sortable.js')?>"></script>
    <script src="<?=fingerprint('/js/sidebar.js')?>"></script>
    <script src="<?=fingerprint('/js/RecordRTC.min.js')?>"></script>
    <script>
      var urilocation = '<?=$location?>';
      var dialogcontent = new widgets.section(document.querySelector('#root-content'));
      var rootcontent = new widgets.section(document.querySelector('#root-content'));
      function logout() {
        postRPCJson('/?json=logout', {}).done(function(data) {
          location.reload();
        });
        return false;
      }
      
      window.onresize=function() {
        rootcontent.resize();
      }
      setViewMode('<?=$moduleclass::$user->getViewMode()?>');

      (async () => {
      <?php
        foreach($locmodules as $module) {
          if($module->module instanceof \view\View) {
            $module->module->scripts();
            printf("rootcontent.view.load();\n");
          }
        }
      ?>
      })();
    </script>
  </body>
</html>
