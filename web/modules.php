<?php

  /*! \ingroup coreapi
   *  @{
   */

class Module {

 private $path;
 private $moduleinfo;

 public function __construct($path) {
    $this->path = $path;
    $this->moduleinfo=$this->register();
 }

 public function __call($method, $arguments) {
   if(file_exists(dirname(__FILE__).'/modules/'.$this->path.'.php')) {
     require_once(dirname(__FILE__).'/modules/'.$this->path.'.php');
       return call_user_func_array(array(str_replace('/','\\',$this->path).'\\Module',$method),$arguments);
   }
 }

 public function method_exists($method) {
   if(file_exists(dirname(__FILE__).'/modules/'.$this->path.'.php')) {
     require_once(dirname(__FILE__).'/modules/'.$this->path.'.php');
     return method_exists(str_replace('/','\\',$this->path).'\\Module',$method);
   }
   return false;
 }

 public function getPath() {
   if(isset($this->moduleinfo['path'])) return $this->moduleinfo['path'];
   return null;
 }

 public function getNamespace() {
   if(isset($this->moduleinfo['namespace'])) return $this->moduleinfo['namespace'];
   return null;
 }

 public function getFilepath() {
   return $this->path;
 }

 public function getMenu() {
   if(isset($this->moduleinfo['menu'])) {
     if($this->check()) return $this->moduleinfo['menu'];
   }
   return null;
 }

}

function getModules() {
  global $modules;
  global $cache;

  function getSubModules($path) {
    $result = array();
    if ($dh = opendir(dirname(__FILE__).'/modules'.((strlen($path)==0)?'':"/$path"))) {
      while (($file = readdir($dh)) !== false) {
        if($file[0]!='.') {
          if(substr($file,-4)=='.php') {
            $module = new Module(((strlen($path)==0)?'':"$path/").substr($file,0,-4));
            if($module->getPath()) $result[$module->getPath()] = $module;
            else $result[] = $module;
          } elseif(is_dir(dirname(__FILE__).'/modules'.((strlen($path)==0)?'':"/$path")."/$file")) {
            $result = array_merge($result,getSubModules(((strlen($path)==0)?'':"$path/")."$file"));
          }
        }
      }
      closedir($dh);
    }
    return $result;
  }

  $result = $cache->get('webmodules');
  if(!$result) {
    $result = getSubModules('');
    $cache->set('webmodules',$result,60);
  }
  return $result;
}

function menucmp(&$a, &$b) {
   if($a['data'][1]==$b['data'][1]) {
     if(isset($a['level'])&&isset($b['level'])&&($a['level']==$b['level'])) {
       if($a['parent'][1]==$b['parent'][1]) {
         if($a['data'][0]==$b['data'][0]) {
           return 0;
         }
         return ($a['data'][0]<$b['data'][0])?-1:1;
       }
       return ($a['parent'][1]<$b['parent'][1])?-1:1;
     }
     if($a['data'][0]==$b['data'][0]) {
       return 0;
     }
     return ($a['data'][0]<$b['data'][0])?-1:1;
   }
   return ($a['data'][1]<$b['data'][1])?-1:1;
}

function getSiblingModule($location) {
     global $webmodules;
     $tmpmenu = array('manage' => array(), 'settings' => array(), 'cdr' => array(), 'help' => array());
     foreach($webmodules as $path => $module) {
       if(!is_numeric($path)) {
         if(((strlen($location)===0)||(strpos($path,$location)===0))) {
           $islink = $module->method_exists('render');
           $subpath=explode('/',$path);
           array_pop($subpath);
           if($islink&&$module->check()&&checkScope($path)) $tmpmenu[$subpath[0]][$path]=array('data' => $module->getMenu(), 'islink' => $islink, 'level' => count($subpath), 'parent' => (isset($webmodules[implode($subpath,'/')])?$webmodules[implode($subpath,'/')]->getMenu():null));
         }
       }
     }
     uasort($tmpmenu['manage'], 'menucmp');
     uasort($tmpmenu['settings'], 'menucmp');
     uasort($tmpmenu['cdr'], 'menucmp');
     uasort($tmpmenu['help'], 'menucmp');
     $section = null;
     if(!empty($tmpmenu['manage'])) {
       $section = 'manage';
     } elseif(!empty($tmpmenu['settings'])) {
       $section = 'settings';
     } elseif(!empty($tmpmenu['cdr'])) {
       $section = 'cdr';
     } elseif(!empty($tmpmenu['help'])) {
       $section = 'help';
     }
     $newlocation='';
     if($section) {
       reset($tmpmenu[$section]);
       $newlocation = key($tmpmenu[$section]);
     }
     return $newlocation;
}

function getModuleByPath($path) {
     global $webmodules;

     $result = null;
     if(isset($webmodules[$path])&&$webmodules[$path]->check()) $result = $webmodules[$path];
     return $result;
}

function getModulesByNameSpace($namespace) {
     global $webmodules;

     $tmpmenu = array();
     if(isset($webmodules))
       foreach($webmodules as $module)
         if(($module->getNamespace()==$namespace)&&($module->check())) $tmpmenu[]=$module;
     return $tmpmenu;
}

function getModuleByNameSpace($namespace) {
     $result = null;
     $modules = getModulesByNameSpace($namespace);
     if(count($modules)==1) $result = $modules[0];
     return $result;
}

/** @} */
?>