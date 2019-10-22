<?php

namespace core\cdr\cdr;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => null, "namespace" => 'cdr/processor');
    return $result;
  }

  public function check($write = false) {
    global $modules;
    $result = true;
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function extrastates() {
    $result=array();
    foreach(getModulesByNameSpace('cdr/filter') as $filter) {
      if($filter->method_exists('states')) {
        $result=array_merge($result, $filter->states());
      }
    }
    return $result;
  }

  public function process($cdrdata) {
    global $permissions;
    $haszones=false;
    $zonesmodule=getmoduleByNameSpace('core/seczones');
    if($zonesmodule) $zonesmodule->getCurrentSeczones();
    if($zonesmodule&&!empty($permissions['zones'])) {
      $haszones=true;
    }

    $result=array();
    $filters=array();

    function subProcess(&$filters, $key, &$master, $haszones) {
      $filterres=false;
      foreach($filters as $filter) {
        if(isset($master[$key])&&in_array($master[$key]['entry']['app'], $filter['apps'])) {
          $filterres|=$filter['module']->filter(array('record' => &$key, 'records' => &$master));
        }
      }
      if(!$filterres&&$haszones) unset($master[$key]);
      if(!$filterres&&isset($master[$key])&&isset($master[$key]['value'])) {
        $records=&$master[$key]['value'];
        foreach($records as $rkey => $record) {
          subProcess($filters, $rkey, $records, $haszones);
        }
      }
    }

    function postProcessDate($key, &$master) {
      $master[$key]['from']=$master[$key]['from']->format(\DateTime::ISO8601);
      $master[$key]['answer']=$master[$key]['answer']->format(\DateTime::ISO8601);
      $master[$key]['to']=$master[$key]['to']->format(\DateTime::ISO8601);
      if(isset($master[$key]['value'])) {
        $records=&$master[$key]['value'];
        foreach($records as $rkey => $record) {
          postProcessDate($rkey, $records);
        }
      }
    }

    foreach(getModulesByNameSpace('cdr/filter') as $filter) {
      if($filter->method_exists('apps')) {
        $filters[]=array('apps'=>$filter->apps(), 'module'=>$filter);
      }
    }
    foreach($cdrdata as $record) {
      if(isset($result[$record['uid']])) {
        if($result[$record['uid']]['from']>$record['from']) {
          $result[$record['uid']]['from']=clone $record['from'];
          $result[$record['uid']]['seconds']=getDateDiff($result[$record['uid']]['from'], $result[$record['uid']]['to']);
        }
        if($result[$record['uid']]['to']<$record['to']) {
          $result[$record['uid']]['to']=clone $record['to'];
          $result[$record['uid']]['duration']=getDateDiff($result[$record['uid']]['from'], $result[$record['uid']]['to']);
          $result[$record['uid']]['seconds']=getDateDiff($result[$record['uid']]['answer'], $result[$record['uid']]['to']);
        }
        $result[$record['uid']]['value'][$record['id']]=$record;
      } else {
        $result[$record['uid']]=$record;
      }
    }
    foreach(array_reverse($result) as $uid => $record) {
      if(isset($record['lid'])) {
        if(isset($result[$record['lid']])) {
          if($result[$record['lid']]['from']>$record['from']) {
            $result[$record['lid']]['from']=clone $record['from'];
            $result[$record['lid']]['seconds']=getDateDiff($result[$record['lid']]['from'], $result[$record['lid']]['to']);
          }
          if($result[$record['lid']]['to']<$record['to']) {
            $result[$record['lid']]['to']=clone $record['to'];
            $result[$record['lid']]['duration']=getDateDiff($result[$record['lid']]['from'], $result[$record['lid']]['to']);
            $result[$record['lid']]['seconds']=getDateDiff($result[$record['lid']]['answer'], $result[$record['lid']]['to']);
          }
          $result[$record['lid']]['value'][$uid]=&$result[$uid];
          unset($result[$uid]);
        }
      }
    }
    foreach($result as $uid => $record) {
      subProcess($filters, $uid, $result, $haszones);
    }
    foreach($result as $uid => $record) {
      postProcessDate($uid, $result);
    }
    return $result;
  }

}

?>
