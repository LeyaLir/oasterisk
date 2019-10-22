<?php

namespace confbridge\views\schedule;


class Module {

  public function register() {
    $result = array("path" => 'manage/schedule', "menu" => array("Расписание конференций", 5, "oi oi-clock"), "namespace" => null);
    return $result;
  }

  public function check($write = false) {
    global $modules;
    global $permissions;
    $result = checkPriv('system_info');
    $result &= checkLicense('oasterisk-confbridge');
    return $result;
  }

  public function info() {
    $result = array("zoneclass" => 'dashboard_panel');
    return $result;
  }

  private static function mintime(&$room) {
    if(count($room)>0) {
      $result=$room[0]['time'];
      for($i=1; $i<count($room); $i++) {
        if($room[$i]['time']<$result) $result=$room[$i]['time'];
      }
    } else {
      $result=time();
    }
    return $result;
  }

  private static function orderuser($a, $b) {
    if($a['time']==$b['time']) {
      return 0;
    }
    if($a['time']<$b['time']) {
      return -1;
    } else {
      return 1;
    }
  }

  private static function orderroom($a, $b) {
    $atime=self::mintime($a);
    $btime=self::mintime($b);
    if($atime==$btime) {
      return 0;
    }
    if($atime<$btime) {
      return -1;
    } else {
      return 1;
    }
  }

  public function json() {
    global $ami;
    global $permissions;
    $result = array();
    switch($_GET['json']) {
      case 'schedule': {
        $confmodule=getModuleByNamespace('confbridge');
        if($confmodule) {
          $shedules=array();
          $path='/var/spool/asterisk/outgoing';
          if($dir = opendir($path)) {
            while(($file = readdir($dir)) !== false) {
              if((filetype($path.'/'.$file)=='file')&&(strpos($file, 'room_')===0)) {
                $time=filemtime($path.'/'.$file);
                if(!preg_match('/^room_(.*)_group_(.*)_user_([0-9]+).call$/m',$file,$match))
                  preg_match('/^room_(.*)_user_()([0-9]+).call$/m',$file,$match);
                $schedules[$match[1]][]=array('user' => $match[3], 'group' => $match[2], 'time' =>  $time);
              }
            }
            closedir($dir);
          }
          $result['schedule']=$confmodule->getSchedulePersistentRooms(new \DateTime('@'.$_GET['date']));
          $mintime=time();
          if($_GET['date']>$mintime) $mintime=$_GET['date'];
          foreach($result['schedule'] as $roomid => $room) {
            foreach($room as $entryid => $entry) {
              if(isset($schedules[$roomid])) {
                foreach($schedules[$roomid] as $schedule) {
                  if(($entry['group']==$schedule['group'])&&($entry['user']==$schedule['user'])) {
                    if(($schedule['time']>=$mintime)&&($schedule['time']<($_GET['date']+86400))) {
                      $result['schedule'][$roomid][$entryid]['real'] = true;
                      $result['schedule'][$roomid][$entryid]['time'] = $schedule['time'];
                    } elseif($result['schedule'][$roomid][$entryid]['time']<$schedule['time']) {
                      unset($result['schedule'][$roomid][$entryid]);
                    }
                    break;
                  }
                }
              }
              if(!isset($result['schedule'][$roomid][$entryid])) continue;
              if($entry['group']=='') {
                $result['schedule'][$roomid][$entryid]['callerid']=getDB('conf_'.$roomid, 'user_'.$entry['user'].'/callerid');
                $result['schedule'][$roomid][$entryid]['chan']=getDB('conf_'.$roomid, 'user_'.$entry['user'].'/chan');
                $result['schedule'][$roomid][$entryid]['extnum']=getDB('conf_'.$roomid, 'user_'.$entry['user'].'/extnum');
              } else {
                $result['schedule'][$roomid][$entryid]['callerid']=getDB('group_'.$entry['group'], 'user_'.$entry['user'].'/callerid');
                $result['schedule'][$roomid][$entryid]['chan']=getDB('group_'.$entry['group'], 'user_'.$entry['user'].'/chan');
                $result['schedule'][$roomid][$entryid]['extnum']=getDB('group_'.$entry['group'], 'user_'.$entry['user'].'/extnum');
              }
              if(!(($result['schedule'][$roomid][$entryid]['time']>=$mintime)&&($result['schedule'][$roomid][$entryid]['time']<($_GET['date']+86400)))) unset($result['schedule'][$roomid][$entryid]);
            }
            if(count($result['schedule'][$roomid])==0) unset($result['schedule'][$roomid]);
              else usort($result['schedule'][$roomid], array(__CLASS__, "orderuser"));
          }
          uasort($result['schedule'], array(__CLASS__, "orderroom"));
        }
      } break;
      case 'reschedule': {
        $confmodule=getModuleByNamespace('confbridge');
        $result['status']='failed';
        if($confmodule) {
          if(isset($_GET['userid'])) {
            $confmodule->rescheduleRoomUser($_GET['roomid'], $_GET['userid'], $_GET['groupid'], $_GET['date']);
            $result['status']='success';
          } elseif(isset($_GET['roomid'])) {
            $confmodule->cancelPersistentRoom($_GET['roomid']);
            $confmodule->schedulePersistentRoom($_GET['roomid'], new \DateTime('@'.$_GET['date']));
            $result['status']='success';
          } else {
            $confmodule->schedulePersistentRooms()?'success':'failed';
            $result['status']='success';
          }
        }
      } break;
      case 'reset': {
        $confmodule=getModuleByNamespace('confbridge');
        $result['status']='failed';
        if($confmodule) {
          $rooms=$confmodule->getPersistentRooms();
          foreach($rooms as $room) {
            $confmodule->cancelPersistentRoom($room);
          }
          $confmodule->schedulePersistentRooms();
          $result['status']='success';
        }
      } break;
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
    <script>
      var schedule=null;
      var datetime=null;
      var dialog=null;

      function rescheduleRooms(aobject) {
        $.getJSON('/<?=$location?>',{json: 'reschedule'}).done(function(data) {
          switch(data.status) {
            case 'success': showalert('success', 'Расписание было обновлено'); break;
            case 'failed': showalert('danger', 'Не удалось обновить расписание'); break;
          }
          loadSchedule();
        });
        dialog.hide();
      }

      function rescheduleRoom(aobject) {
        $.getJSON('/<?=$location?>',{json: 'reschedule', roomid: aobject.getID(), date: datetime.getMoment().unix()+86400}).done(function(data) {
          switch(data.status) {
            case 'success': showalert('success', 'Комната успешно перепланирована'); break;
            case 'failed': showalert('danger', 'Не удалось перепланировать комнату'); break;
          }
          loadSchedule();
        });
      }

      function resetRooms(aobject) {
        $.getJSON('/<?=$location?>',{json: 'reset'}).done(function(data) {
          switch(data.status) {
            case 'success': showalert('success', 'Расписание было сброшено'); break;
            case 'failed': showalert('danger', 'Не удалось сбросить расписание'); break;
          }
          loadSchedule();
        });
        dialog.hide();
      }

      function rescheduleUser(aobject, entry) {
        var user=entry.id.match(/group_(.*)_user_(.*)/i);
        var groupid=user[1];
        var userid=user[2];
        $.getJSON('/<?=$location?>',{json: 'reschedule', date: datetime.getMoment().unix()+86400, roomid: aobject.labeltext, groupid: groupid, userid: userid}).done(function(data) {
          switch(data.status) {
            case 'success': showalert('success', 'Участник конференции успешно перепланирован'); break;
            case 'failed': showalert('danger', 'Не удалось перепланировать участника'); break;
          }
          loadSchedule();
        });
        return false;
      }

      function loadSchedule() {
        $.getJSON('/<?=$location?>',{json: 'schedule', date: datetime.getMoment().unix()}).done(function(data) {
          schedule.node.textContent='';
          if(data.schedule.length==0) showalert('warning', 'Нет расписания на указанную дату');
          for(roomid in data.schedule) {
            var list=[];
            for(i in data.schedule[roomid]) {
              list.push({id: 'group_'+data.schedule[roomid][i].group+'_user_'+data.schedule[roomid][i].chan, text: data.schedule[roomid][i].callerid, subtext: data.schedule[roomid][i].chan, badge: (new moment(data.schedule[roomid][i].time*1000)).format('HH:mm'), opacity: data.schedule[roomid][i].real?100:50});
            }
            var obj = new widgets.list(schedule, {value: list, id: 'room_'+roomid, remove: true, columns: 3}, roomid);
            obj.onRemove = rescheduleUser;
            var schedroom = new widgets.button(obj.label, {id: roomid, icon: 'trash', class: 'danger'}, "");
            schedroom.node.classList.add('ml-4');
            schedroom.onClick = rescheduleRoom;
          }
        });
      }

      $(function () {
        var items=[];
        dialog = new widgets.dialog(rootcontent, {id: 'resetdialog'}, "Обновление/сброс расписания планировщика");
        dialog.dialog.classList.remove('modal-lg');
        dialog.dialog.classList.add('modal-md');
        var obj = new widgets.label(dialog, {}, "Выберите действие с расписанием.", "<b>Сброс расписания</b> - удаляет все запланированные вызовы и создает их заново, проводимые вызовы, собранные через планировщик будут отменены.<br><b>Обновление расписания</b> - создает отстутвующие записи в расписании, если они не были созданы автоматической проверкой расписания (в начале каждого часа).");
        obj = new widgets.button(dialog.footer, {class: 'danger'}, "Сбросить");
        obj.onClick = resetRooms;
        obj = new widgets.button(dialog.footer, {class: 'warning'}, "Обновить");
        obj.onClick = rescheduleRooms;
        dialog.closebtn.setParent(dialog.footer);
        dialog.savebtn.hide();

        card = new widgets.section(rootcontent,null);
        var sect = new widgets.section(card,null);
        sect.node.classList.add('row');
        var column = new widgets.columns(sect,2);
        column.node.classList.remove('col-lg-6');
        column.node.classList.add('col-sm-7');
        column.node.classList.add('col-lg-8');
        column.node.classList.add('col-xl-9');
        datetime = new widgets.datetime(column, {id: 'date', format: 'DD.MM.YYYY', value: new moment().startOf("day"), from: new moment().startOf("day")}, "Расписание планировщика на", "Выберите дату на котрую нужно отобразить события планировщика");
        datetime.onChange = loadSchedule;
        var column = new widgets.columns(sect,2);
        column.node.classList.remove('col-lg-6');
        column.node.classList.add('col-sm-5');
        column.node.classList.add('col-lg-4');
        column.node.classList.add('col-xl-3');
        column.node.classList.add('text-center');
        obj = new widgets.button(column, null, "Обновить планировщик");
        obj.onClick = function() {dialog.show()};
        schedule = new widgets.section(card, null);

        loadSchedule();
      });
    </script>
    <?php
  }

  public function render() {
  }

}

?>