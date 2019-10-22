<?php

namespace confbridge\dashboard\rooms;

use Piwik\Ini\IniReader;

class Module {

  public function register() {
    $result = array("path" => null, "menu" => 'Конференц-комнаты', "namespace" => 'manage/dashboard');
    return $result;
  }

  public function check($write = false) {
    return checkLicense('oasterisk-confbridge');
  }

  private static function orderroom($a, $b) {
    return strcmp($a['number'],$b['number']);
  }

  public function json() {
    $result = array();
    $rooms = array();
    $confmodule = null;
    foreach(getModulesByNameSpace('confbridge') as $module) $confmodule=$module;
    if($confmodule) {
      $nums=array();
      $rooms=$confmodule->getRoomList();
      foreach($rooms as $roomid => $room) {
        $nums[]=$room['number'];
        $room_info = $confmodule->getRoomInfo($room['number']);
        if(isset($room_info['max_members'])) {
          $rooms[$roomid]['avail']=$room_info['max_members'];
        } else {
          $rooms[$roomid]['avail']=0;
        }
        $rooms[$roomid]['active']=false;
        if(!checkEffectivePriv('confbridge_room', $room['number'], 'settings_reader')) {
          unset($rooms[$roomid]);
        }
      }
      $prooms=$confmodule->getPersistentRooms();
      foreach($prooms as $roomid) {
        if(checkEffectivePriv('confbridge_room', $roomid, 'settings_reader')) {
          $room_info = $confmodule->getPersistentRoom($roomid);
          $room['active']=$room_info['active'];
          if(!in_array($roomid, $nums)) {
            $room['number']=$roomid;
            $room['count']=0;
            if(!empty($room_info['maxcount'])) {
              $room['avail']=$room_info['maxcount'];
            } elseif(isset($room_info['profile'])) {
              $reader = new IniReader();
              $confbridgecfg = $reader->readFile('/etc/asterisk/confbridge.conf');
              if(isset($confbridgecfg[$room_info['profile']])) {
                $res = $confbridgecfg[$room_info['profile']];
                unset($res['type']);
              }
              if(isset($res['max_members'])) {
                $room['avail']=$res['max_members'];
              } else {
                $room['avail']=0;
              }
            } else {
              $room['avail']=0;
            }
            $rooms[]=$room;
          } else {
            foreach($rooms as $lroomid => $room) {
              if($room['number']==$roomid) {
                $rooms[$lroomid]['active']=$room_info['active'];
              }
            }
          }
        }
      }
    }
    usort($rooms, array(__CLASS__, "orderroom"));
    $result['rooms'] = $rooms;
    return $result;
  }

  public function scripts() {
    global $permissions;
    ?>
    if(data.rooms.length) {
      var rooms=$('<div class=\"list-group\"></div>');
      for(var i = 0; i < data.rooms.length; i++) {
        var badgeclass='success';
        var cardclass='';
        if(data.rooms[i].avail!=0) {
          if(data.rooms[i].count>(data.rooms[i].avail*0.65)) badgeclass='warning';
          if(data.rooms[i].count>(data.rooms[i].avail*0.9)) badgeclass='danger';
        }
        if(data.rooms[i].active) cardclass='list-group-item-success';
        $('<a '+
<?php if(in_array('system_control', $permissions['privs'])) { ?>
         'href=\"/manage/rooms?id='+data.rooms[i].number+'\" '+
<?php } ?>
         'class=\"small list-group-item '+cardclass+' list-group-item-action justify-content-between\">'+data.rooms[i].number+'<span class=\"badge badge-'+badgeclass+' badge-pill right\">'+data.rooms[i].count+((data.rooms[i].avail!=0)?('/'+data.rooms[i].avail):'')+'</span></a>').appendTo(rooms);
      }
      $('#rooms .card-block').html(rooms);
    } else $('#rooms .card-block').html('');
    <?php
  }

  public function render() {
    printf("
<div class='card' id='rooms'>
 <div class='card-header'>
  Конференц-комнаты
 </div>
 <div class='card-block'>
 </div>
</div>
    ");
  }

}

?>