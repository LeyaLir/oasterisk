<?php

namespace core;

class RTPSettings extends \view\View {
  
  public static function getLocation() {
    return 'settings/general/rtp';
  }

  public static function getAPI() {
    return 'general/rtp';
  }

  public static function getViewLocation() {
    return 'general/rtp';
  }

  public static function getMenu() {
    return (object) array('name' => 'Параметры RTP', 'prio' => 2, 'icon' => 'oi oi-rss', 'mode' => 'expert');
  }

  public static function check() {
    $result = true;
    $result &= self::checkPriv('settings_reader');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public function implementation() {
    ?>
      <script>

      async function init(parent, data) {

        this.subcard1 = new widgets.section(parent,null,_("Диапазон RTP портов"));
        this.rtpstart = new widgets.input(this.subcard1, {id: 'rtpstart', pattern: '[0-9]+'}, "От");
        this.rtpend = new widgets.input(this.subcard1, {id: 'rtpend', pattern: '[0-9]+'}, "До");

        this.subcard2 = new widgets.section(parent,null,_("Настройки RTP"));
        this.rtpchecksums = new widgets.checkbox(this.subcard2, {single: true, id: 'rtpchecksums', value: false}, "Подсчитывать контрольную сумму для UDP");
        this.dtmftimeout = new widgets.input(this.subcard2, {id: 'dtmftimeout', pattern: '[0-9]+'}, "Длительность DTMF сигнализации в звуковом тракте", "Длительность отправляемого DTMF сигнала в самплах, равных 1/8000 секунды");
        this.rtcpinterval = new widgets.input(this.subcard2, {id: 'rtcpinterval', pattern: '[0-9]+'}, "Таймаут между отчётами RTCP");
        this.strictrtp = new widgets.checkbox(this.subcard2, {single: true, id: 'strictrtp', value: false}, "Отбрасывать RTP пакеты, который приходят не от источника RTP");
        this.probation = new widgets.input(this.subcard2, {id: 'probation', pattern: '[0-9]+'}, "Количество RTP пакетов необходимое чтобы запомнить новый адрес вещания", "Количество RTP пакетов, которое должно быть получено с другого адреса/порта источника чтобы запомнить новый адрес вещания. Опция активна, если активировано отбрасывание RTP пакетов");
        this.dtls_mtu = new widgets.input(this.subcard2, {id: 'dtls_mtu', pattern: '[0-9]+'}, "MTU для фрагментации пакетов DTLS");

        this.subcard3 = new widgets.section(parent,null,_("Поддержка I.C.E."));
        this.icesupport = new widgets.checkbox(this.subcard3, {single: true, id: 'icesupport', value: false}, "Включить поддержку ICE");
        this.stunaddr = new widgets.input(this.subcard3, {id: 'stunaddr', pattern: '[0-9.:/_A-z-]+', placeholder: 'Не задано'}, "Адрес STUN сервера");
        this.stunblacklist = new widgets.iplist(this.subcard3, {id: 'stun_blacklist'}, "Запрещённые STUN");
        this.iceblacklist = new widgets.iplist(this.subcard3, {id: 'ice_blacklist'}, "Запрещённые ICE");    

        this.subcard4 = new widgets.section(parent,null,_("Настройки серверов TURN"));
        this.turnaddr = new widgets.input(this.subcard4, {id: 'turnaddr', pattern: '[0-9.:/_A-z-]+', placeholder: 'Не задано'}, "Адрес TURN сервера ретрансляции");
        this.turnusername = new widgets.input(this.subcard4, {id: 'turnusername', pattern: '[0-9_A-z]+', placeholder: 'Не задано'}, "Имя пользователя для авторизации на TURN сервере");
        this.turnpassword = new widgets.input(this.subcard4, {password: true, id: 'turnpassword', placeholder: 'Не задано'}, "Пароль для авторизации на TURN сервере");
      }
  
      </script>
    <?php
  }
}

?>