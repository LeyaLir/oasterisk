<?php

  function menucmp(&$a, &$b) {
    if($a->data->prio==$b->data->prio) {
      if(isset($a->parent)&&isset($b->parent)&&isset($a->level)&&isset($b->level)&&($a->level==$b->level)) {
        if($a->parent->prio==$b->parent->prio) {
          if($a->data->name==$b->data->name) {
            return 0;
          }
          return ($a->data->name<$b->data->name)?-1:1;
        }
        return ($a->parent->prio<$b->parent->prio)?-1:1;
      }
      if($a->data->name==$b->data->name) {
        return 0;
      }
      return ($a->data->name<$b->data->name)?-1:1;
    }
    return ($a->data->prio<$b->data->prio)?-1:1;
  }

  function getSiblingPath($location) {
    $mode = null;
    $maxlevel = 0;
    $modules = findModulesByClass('view\Menu');
    $tmpmenu = array('manage' => array(), 'settings' => array(), 'statistics' => array());
    if(!\Module::$user) \Module::initPermissions();
    foreach($modules as $module) {
      if(((strlen($location)===0)||(strpos($module->location, $location)===0))) {
        $subpath=explode('/', $module->location);
        array_pop($subpath);
        $classname = $module->class;
        if(!$mode) $mode=$classname::$user->getViewMode();
        $item = $classname::getMenu();
        if(!isset($item->mode)) $item->mode = 'basic';
        $islink = count($subpath)?is_subclass_of($classname, 'view\View'):false;
        $parentmodule = findModuleByPath(implode('/', $subpath));
        $parentclassname = $parentmodule?$parentmodule->class:null;
        if(count($subpath)>$maxlevel) $maxlevel = count($subpath);
        if($islink&&$classname::check()&&$classname::checkScope($module->location)) $tmpmenu[$subpath[0]][$module->location]=(object) array('data' => $item, 'islink' => $islink, 'level' => count($subpath), 'parent' => ($parentclassname?$parentclassname::getMenu():null));
      }
    }
    uasort($tmpmenu['settings'], 'menucmp');
    uasort($tmpmenu['manage'], 'menucmp');
    uasort($tmpmenu['statistics'], 'menucmp');
    $section = null;
    if(!empty($tmpmenu['manage'])) {
      $section = 'manage';
    } elseif(!empty($tmpmenu['settings'])) {
      $section = 'settings';
    } elseif(!empty($tmpmenu['statistics'])) {
      $section = 'statistics';
    }
    $newlocation='';
    if($section) {
      $level = 1;
      while(($newlocation=='')&&($level<=$maxlevel)) {
        reset($tmpmenu[$section]);
        $visible = false;
        while(!$visible) {
          $visible = true;
          $entry = current($tmpmenu[$section]);
          switch($entry->data->mode) {
            case 'advanced': {
              if($mode == 'basic') $visible = false;
            } break;
            case 'expert': {
              if($mode != 'expert') $visible = false;
            } break;
          }
          if($entry->level!=$level) $visible = false;
          if(!$visible&&(next($tmpmenu[$section])===false)) break;
        }
        if($visible) $newlocation = key($tmpmenu[$section]);
        $level++;
      }
    }
    return $newlocation;
  }

  function addMenu(&$menu, $link, $iscollection, $icon, $title, &$submenu=null, $active=false, $mode = 'basic') {
     $menu[]=(object) array('link' => $link, 'collection' => $iscollection, 'icon' => $icon, 'title' => $title, 'submenu' => &$submenu, 'active' => $active, 'mode' => $mode);
  }

  function setActiveMenu(&$menu, $link) {
    global $moduleclass;
    $mode = $moduleclass::$user->getViewMode();
    $result = false;
    foreach($menu as $value) {
      $visible = true;
      switch($value->mode) {
        case 'advanced': {
          if($mode == 'basic') $visible = false;
        } break;
        case 'expert': {
          if($mode != 'expert') $visible = false;
        } break;
      }
      if($visible&&($value->link==$link)) {
        $value->active=true;
        $result = true;
        break;
      } else
        $value->active=false;
      if(isset($value->submenu)&&count($value->submenu)>0) {
        if(setActiveMenu($value->submenu, $link)) {
          $value->active=true;
          $result = true;
          break;
        }
      }
    }
    return $result;
  }

  function genMainMenu(&$menu) {
     $result = '';
     foreach($menu as $entry) {
        $result.=sprintf("<li class='nav-item%s'>\n <a href='%s' class='nav-link d-flex'><i class='%s'></i><span class='d-none d-sm-inline-block'>%s</span></a>\n</li>\n", $entry->active?' active':'', $entry->link, $entry->icon, $entry->title);
     }
     return $result;
  }

  function genLeftMenu(&$menu) {
    global $moduleclass;
    $mode = $moduleclass::$user->getViewMode();
    $result = '';
    foreach($menu as $entry) {
      $visible = true;
      switch($entry->mode) {
        case 'advanced': {
          if($mode == 'basic') $visible = false;
        } break;
        case 'expert': {
          if($mode != 'expert') $visible = false;
        } break;
      }
      if($entry->link||(count($entry->submenu)>0)) {
        $entryid=uniqid('lm-');
        $result.=sprintf("<li class='%s' %s%s><a href='%s'><i class='%s'></i><span> %s</span></a>\n", ($entry->active?' active':'').($visible?'':' d-none'), $entry->collection?" data-collection='true'":"", "data-mode='".$entry->mode."'", ($entry->link)?($entry->link):("#".$entryid."' data-toggle='collapse"), $entry->icon?$entry->icon:'oi oi-list', $entry->title);
        if(count($entry->submenu)>0) {
          $result.='<ul id="'.$entryid.'" class="list-unstyled collapse" data-parent="#lmenuaccordion">';
          $result.=genLeftMenu($entry->submenu);
          $result.='</ul>';
        }
        $result.='</li>';
      }
     }
     return $result;
  }

  function getMainMenu() {
    $webmodules = findModulesByClass('view\Menu');
    $hasmanage=false;
    $hassettings=false;
    $hasstatistics=false;
    if(count($webmodules)) {
      $webmoduleclass = $webmodules[0]->class;
      $permissionscope = $webmoduleclass::$user->group->scope;
      if($permissionscope==null) {
        $hasmanage=true;
        $hasstatistics=true;
      } else {
        foreach($permissionscope as $scope) {
          if(strpos($scope, 'manage')===0) $hasmanage=true;
          if(strpos($scope, 'statistics')===0) $hasstatistics=true;
        }
      }
    }
    $anymanage=false;
    $anysettings=false;
    $anystatistics=false;
    foreach($webmodules as $module) {
      $moduleclass=$module->class;
      $path = $module->location;
      $checkresult = $moduleclass::check();
      if(strpos($path, 'manage')===0) {
        $anymanage |= $checkresult;
      } elseif(strpos($path, 'settings')===0) {
        $anysettings |= $checkresult;
      } elseif(strpos($path, 'statistics')===0) {
        $anystatistics |= $checkresult;
      }
    }
    $hasmanage&=$anymanage;
    $hassettings&=$anysettings;
    $hasstatistics&=$anystatistics;
    $menu = array();
    if($hasmanage) addMenu($menu,'/manage', false, 'oi oi-dashboard','Управление');
    if($hasstatistics) addMenu($menu,'/statistics', false,'oi oi-bar-chart','Статистика');
    preg_match('/(\/[a-zA-Z-0-9\-]*)/', '/'.$GLOBALS['location'], $match);
    setActiveMenu($menu,$match[1]);
    return genMainMenu($menu);
  }

  function getLeftMenu() {
     $webmodules = getModulesByClass('view\Menu');
     preg_match('/(\/[a-zA-Z-0-9\-]*)/', '/'.$GLOBALS['location'], $match);
     $tmpmenu = array();
     $maxpath = 0;
     foreach($webmodules as $module) {
       $moduleclass = get_class($module);
       $path = $moduleclass::getLocation();
       if(strpos('/'.$path, $match[1])===0) { //get root class menu only
         $item = $moduleclass::getMenu();
         if(!isset($item->mode)) $item->mode = 'basic';
         $mp = substr_count($path, '/');
         if($mp > $maxpath) $maxpath=$mp;
         if($item) $tmpmenu[$path]=(object) array('data' => $item, 'islink' => is_subclass_of($moduleclass, 'view\View'), 'iscollection' => is_subclass_of($moduleclass, 'view\Collection'), 'submenu' => array());
       }
     }
     uasort($tmpmenu, 'menucmp');
     $menu = array();
     $submenu = &$menu;
     $base = 'oi\' style=\'width: 2rem; text-align: center; box-sizing: content-box; background: url("data:image/svg+xml;utf8,<svg xmlns=\\"http://www.w3.org/2000/svg\\" xmlns:xlink=\\"http://www.w3.org/1999/xlink\\" version=\\"1.1\\" width=\\"40\\" height=\\"30\\"><text x=\\"0\\" y=\\"18\\">%s</text></svg>"); height: 1rem; background-size: %s;\'';
     for($level=1;$level<=$maxpath; $level++) {
       foreach($tmpmenu as $location => $item) {
         if($level==substr_count($location, '/')) {
           unset($submenu);
           if($level>1) {
             $loc=explode('/',$location);
             array_pop($loc);
             $loc=implode('/',$loc);
             if(isset($tmpmenu[$loc])&&isset($tmpmenu[$loc]->submenu)) {
               $submenu = &$tmpmenu[$loc]->submenu;
             } else {
               $submenu = false;
             }
           } else {
             $submenu = &$menu;
           }
           if(is_array($submenu)) {
             if($moduleclass::checkScope($location)) addMenu($submenu, $item->islink?('/'.$location):false, $item->iscollection, isset($item->data->icon)?$item->data->icon:sprintf($base,mb_strtoupper(mb_substr($item->data->name,0,3)),'100%'), $item->data->name, $tmpmenu[$location]->submenu, false, $item->data->mode);
           }
         }
       }
     }
     setActiveMenu($menu,'/'.$GLOBALS['location']);
     return genLeftMenu($menu);
  }

?>
