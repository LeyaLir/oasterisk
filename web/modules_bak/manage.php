<?php
namespace manage;

class Module {

  function check($write=false) {
    return true;
  }

  function json() {

  }

  function render() {
?>
<script>
function updateStatus() {
  $.getJSON('/?json=manage').done(function(data) {
    if(data.users.length) {
      var users=$('<div class="list-group"></div>');
      for(var i = 0; i < data.users.length; i++) {
        var badgeclass='danger';
        switch(data.users[i].status) {
          case 'OK': badgeclass='success'; break;
          case 'BUSY': badgeclass='warning'; break;
        }
        $('<a href="/settings/users?id='+data.users[i].login+'" class="small list-group-item list-group-item-action justify-content-between">'+data.users[i].name+' ('+data.users[i].number+')<span class="badge badge-'+badgeclass+' badge-pill">'+data.users[i].status+'</span></a>').appendTo(users);
      }
      $('#users .card-block').html(users);
    } else $('#users .card-block').html('');
    if(data.calls.length) {
      var calls=$('<ul class="list-group"></ul>');
      for(var i = 0; i < data.calls.length; i++) {
        $('<li class="small list-group-item justify-content-between">'+data.calls[i].from+' -> '+data.calls[i].to+'<span class="badge badge-default badge-pill">'+getUTCTime(UTC((new Date())-data.calls[i].start*1000))+'</span></li>').appendTo(calls);
      }
      $('#calls .card-block').html(calls);
    } else $('#calls .card-block').html('');
    if(data.rooms.length) {
      var rooms=$('<div class="list-group"></div>');
      for(var i = 0; i < data.rooms.length; i++) {
        var badgeclass='success'; 
        if(data.rooms[i].avail!=0) {
          if(data.rooms[i].count>(data.rooms[i].avail*0.7)) badgeclass='warning';
          if(data.rooms[i].count>(data.rooms[i].avail*0.9)) badgeclass='danger';
        }
        $('<a href="/manage/rooms?id='+data.rooms[i].number+'" class="small list-group-item list-group-item-action justify-content-between">'+data.rooms[i].number+'<span class="badge badge-'+badgeclass+' badge-pill">'+data.rooms[i].count+'/'+data.rooms[i].avail+'</span></a>').appendTo(rooms);
      }
      $('#rooms .card-block').html(rooms);
    } else $('#rooms .card-block').html('');
    if(data.trunks.length) {
      var trunks=$('<ul class="list-group"></ul>');
      for(var i = 0; i < data.trunks.length; i++) {
        var badgeclass='success'; 
        if(data.trunks[i].avail!=0) {
          if(data.trunks[i].count>(data.trunks[i].avail*0.7)) badgeclass='warning';
          if(data.trunks[i].count>(data.trunks[i].avail*0.9)) badgeclass='danger';
        }
        $('<li class="small list-group-item justify-content-between">'+data.trunks[i].name+'<span class="badge badge-'+badgeclass+' badge-pill">'+data.trunks[i].count+'/'+data.trunks[i].avail+'</span></li>').appendTo(trunks);
      }
      $('#trunks .card-block').html(trunks);
    } else $('#trunks .card-block').html('');
  });
}
 
$(document).ready(function() {
  updateStatus();
  setInterval('updateStatus()', 5000);
});

</script>
<div class='card-columns'>
<div>
<div class='card' id='users'>
 <div class='card-header'>
  Пользователи
 </div>
 <div class='card-block'>
 </div>
</div>
</div>
<div>
<div class='card' id='calls'>
 <div class='card-header'>
  Вызовы
 </div>
 <div class='card-block'>
 </div>
</div>
</div>
<div>
<div class='card' id='rooms'>
 <div class='card-header'>
  Конференц-комнаты
 </div>
 <div class='card-block'>
 </div>
</div>
</div>
<div>
<div class='card' id='trunks'>
 <div class='card-header'>
  Подключения
 </div>
 <div class='card-block'>
 </div>
</div>
</div>
</div>
<?php
  }

}
?>