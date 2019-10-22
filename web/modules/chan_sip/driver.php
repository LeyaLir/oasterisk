<?php

use Piwik\Ini\ExtenReader;
use Piwik\Ini\ExtenWriter;

namespace chan_sip\driver;

class Module {

  public function register() {
    $result = array("path" => 'settings/drivers/sip', "menu" => array('SIP', 1), "namespace" => 'channel/driver');
    return $result;
  }

  public function check($write = false) {
    global $privileges;
    $result = true;
    $result &= checkPriv('settings_reader');
    $result &= checkLicense('oasterisk-core');
    return $result;
  }

  public function info() {
    $result = array("name" => 'SIP', "class" => 'sip', "trunk" => new self());
    return $result;
  }

  public static function getValue(&$array, $key, $default) {
    if(isset($array[$key])) return $array[$key];
    return $default;
  }

  public static function setValue(&$array, $key, $value) {
    if(isset($array[$key])&&($value==="")) unset($array[$key]);
    if($value!=='') $array[$key] = $value;
    if(count($array)==0) return false;
    return true;
  }

  public static function setSectionValue(&$array, $section, $key, $value) {
    if(isset($array[$section])) {
      if(!self::setValue($array[$section],$key,$value)&&(count($array[$section])==0)) unset($array[$section]);
    }
  }

  public static function reloadConfig() {
    global $ami;
    $ami->send_request('Command', array('Command' => 'sip reload'));
  }

  public function json() {
    $result = array();
    switch($_GET['json']) {
      case "sipdriver-get": {
        $profile = array();
        $reader = new \Piwik\Ini\ExtenReader();
        $data = $reader->readFile('/etc/asterisk/sip.conf');
        $k = 'general';
        $v = $data[$k];
        $profile['allowguest']=self::getValue($v, ';allowguest', '');
        $profile['match_auth_username']=self::getValue($v, ';match_auth_username', '');
        $profile['allowoverlap']=self::getValue($v, ';allowoverlap', '');
        $profile['allowtransfer']=self::getValue($v, ';allowtransfer', '');
        $profile['realm']=self::getValue($v, ';realm', '');
        $profile['domainasrealm']=self::getValue($v, ';domainasrealm', '');
        $profile['recordonfeature']=self::getValue($v, ';recordonfeature', '');
        $profile['recordofffeature']=self::getValue($v, ';recordoffeature', '');
        $profile['bindaddr']=self::getValue($v, ';bindaddr', '');
        $profile['udpbindaddr']=self::getValue($v, ';udpbindaddr', '');
        $profile['tcpbindaddr']=self::getValue($v, ';tcpbindaddr', '');
        $profile['tlsbindaddr']=self::getValue($v, ';tlsbindaddr', '');
        $profile['tcpenable']=self::getValue($v, ';tcpenable', false);
        if($profile['tcpenable']==='yes') $profile['tcpenable']=true;
        if($profile['tcpenable']==='no') $profile['tcpenable']=false;

        $profile['tlsenable']=self::getValue($v, ';tlsenable', false);
        if($profile['tlsenable']==='yes') $profile['tlsenable']=true;
        if($profile['tlsenable']==='no') $profile['tlsenable']=false;

        $profile['tcpauthtimeout']=self::getValue($v, ';tcpauthtimeout', '');
        $profile['tcpauthlimit']=self::getValue($v, ';tcpauthlimit', '');
        $profile['websocket_enabled']=self::getValue($v, ';websocket_enabled', '');
        $profile['websocket_write_timeout']=self::getValue($v, ';websocket_write_timeout', '');
        $profile['srvlookup']=self::getValue($v, ';srvlookup', true);
        if($profile['srvlookup']==='yes') $profile['srvlookup']=true;
        if($profile['srvlookup']==='no') $profile['srvlookup']=false;

        $profile['pedantic']=self::getValue($v, ';pedantic', true);
        if($profile['pedantic']==='yes') $profile['pedantic']=true;
        if($profile['pedantic']==='no') $profile['pedantic']=false;

        $profile['tos_sip']=self::getValue($v, ';tos_sip', 'cs3');
        $profile['tos_audio']=self::getValue($v, ';tos_audio', 'ef');
        $profile['tos_video']=self::getValue($v, ';tos_video', 'af41');
        $profile['tos_text']=self::getValue($v, ';tos_text', 'af41');
        $profile['cos_sip']=self::getValue($v, ';cos_sip', '3');
        $profile['cos_audio']=self::getValue($v, ';cos_audio', '5');
        $profile['cos_video']=self::getValue($v, ';cos_video', '4');
        $profile['cos_text']=self::getValue($v, ';cos_text', '3');
        $profile['maxexpiry']=self::getValue($v, ';maxexpiry', '3600');
        $profile['minexpiry']=self::getValue($v, ';minexpiry', '60');
        $profile['defaultexpiry']=self::getValue($v, ';defaultexpiry', '120');
        $profile['submaxexpiry']=self::getValue($v, ';submaxexpiry', '3600');
        $profile['subminexpiry']=self::getValue($v, ';subminexpiry', '60');
        $profile['mwiexpiry']=self::getValue($v, ';mwiexpiry', '3600');
        $profile['maxforwards']=self::getValue($v, ';maxforwards', '70');
        $profile['qualifyfreq']=self::getValue($v, ';qualifyfreq', '60');
        $profile['qualifygap']=self::getValue($v, ';qualifygap', '100');
        $profile['qualifypeers']=self::getValue($v, ';qualifypeers', '1');
        $profile['keepalive']=self::getValue($v, ';keepalive', '60');
        $profile['notifymimetype']=self::getValue($v, ';notifymimetype', 'text/plain');
        $profile['buggymwi']=self::getValue($v, ';buggymwi', false);
        if($profile['buggymwi']==='yes') $profile['buggymwi']=true;
        if($profile['buggymwi']==='no') $profile['buggymwi']=false;

        $profile['mwi_from']=self::getValue($v, ';mwi_from', '');
        $profile['vmexten']=self::getValue($v, ';vmexten', 'asterisk');
        $profile['preferred_codec_only']=self::getValue($v, ';preferred_codec_only', true);
        if($profile['preferred_codec_only']==='yes') $profile['preferred_codec_only']=true;
        if($profile['preferred_codec_only']==='no') $profile['preferred_codec_only']=false;

        $profile['autoframing']=self::getValue($v, ';autoframing', false);
        if($profile['autoframing']==='yes') $profile['autoframing']=true;
        if($profile['autoframing']==='no') $profile['autoframing']=false;

        $profile['mohinterpret']=self::getValue($v, ';mohinterpret', 'default');
        $profile['mohsuggest']=self::getValue($v, ';mohsuggest', 'default');
        $profile['parkinglot']=self::getValue($v, ';parkinglot', 'default');
        $profile['language']=self::getValue($v, ';language', 'ru');
        $profile['tonezone']=self::getValue($v, ';tonezone', 'utc');
        $profile['relaxdtmf']=self::getValue($v, ';relaxdtmf', false);
        if($profile['relaxdtmf']==='yes') $profile['relaxdtmf']=true;
        if($profile['relaxdtmf']==='no') $profile['relaxdtmf']=false;

        $profile['trustrpid']=self::getValue($v, ';trustrpid', false);
        if($profile['trustrpid']==='yes') $profile['trustrpid']=true;
        if($profile['trustrpid']==='no') $profile['trustrpid']=false;

        $profile['sendrpid']=self::getValue($v, ';sendrpid', false);
        if($profile['sendrpid']==='yes') $profile['sendrpid']=true;
        if($profile['sendrpid']==='no') $profile['sendrpid']=false;

        $profile['rpid_update']=self::getValue($v, ';rpid_update', false);
        if($profile['rpid_update']==='yes') $profile['rpid_update']=true;
        if($profile['rpid_update']==='no') $profile['rpid_update']=false;

        $profile['trust_id_outbound']=self::getValue($v, ';trust_id_outbound', false);
        if($profile['trust_id_outbound']==='yes') $profile['trust_id_outbound']=true;
        if($profile['trust_id_outbound']==='no') $profile['trust_id_outbound']=false;

        $profile['prematuremedia']=self::getValue($v, ';prematuremedia', true);
        if($profile['prematuremedia']==='yes') $profile['prematuremedia']=true;
        if($profile['prematuremedia']==='no') $profile['prematuremedia']=false;

        $profile['progressinband']=self::getValue($v, ';progressinband', false);
        if($profile['progressinband']==='yes') $profile['progressinband']=true;
        if($profile['progressinband']==='no') $profile['progressinband']=false;

        $profile['useragent']=self::getValue($v, ';useragent', 'Asterisk PBX');
        $profile['promiscredir']=self::getValue($v, ';promiscredir', false);
        if($profile['promiscredir']==='yes') $profile['promiscredir']=true;
        if($profile['promiscredir']==='no') $profile['promiscredir']=false;

        $profile['usereqphone']=self::getValue($v, ';usereqphone', false);
        if($profile['usereqphone']==='yes') $profile['usereqphone']=true;
        if($profile['usereqphone']==='no') $profile['usereqphone']=false;

        $profile['dtmfmode']=self::getValue($v, ';dtmfmode', 'rfc2833');
        $profile['compactheaders']=self::getValue($v, ';compactheaders', false);
        if($profile['compactheaders']==='yes') $profile['compactheaders']=true;
        if($profile['compactheaders']==='no') $profile['compactheaders']=false;

        $profile['videosupport']=self::getValue($v, ';videosupport', false);
        if($profile['videosupport']==='yes') $profile['videosupport']=true;
        if($profile['videosupport']==='no') $profile['videosupport']=false;

        $profile['textsupport']=self::getValue($v, ';textsupport', false);
        if($profile['textsupport']==='yes') $profile['textsupport']=true;
        if($profile['textsupport']==='no') $profile['textsupport']=false;

        $profile['maxcallbitrate']=self::getValue($v, ';maxcallbitrate', '384');
        $profile['authfailureevents']=self::getValue($v, ';authfailureevents', false);
        if($profile['authfailureevents']==='yes') $profile['authfailureevents']=true;
        if($profile['authfailureevents']==='no') $profile['authfailureevents']=false;

        $profile['alwaysauthreject']=self::getValue($v, ';alwaysauthreject', true);
        if($profile['alwaysauthreject']==='yes') $profile['alwaysauthreject']=true;
        if($profile['alwaysauthreject']==='no') $profile['alwaysauthreject']=false;

        $profile['auth_options_requests']=self::getValue($v, ';auth_options_requests', false);
        if($profile['auth_options_requests']==='yes') $profile['auth_options_requests']=true;
        if($profile['auth_options_requests']==='no') $profile['auth_options_requests']=false;

        $profile['accept_outofcall_message']=self::getValue($v, ';accept_outofcall_message', true);
        if($profile['accept_outofcall_message']==='yes') $profile['accept_outofcall_message']=true;
        if($profile['accept_outofcall_message']==='no') $profile['accept_outofcall_message']=false;

        $profile['outofcall_message_context']=self::getValue($v, ';outofcall_message_context', 'messages');
        $profile['auth_message_requests']=self::getValue($v, ';auth_message_requests', true);
        if($profile['auth_message_requests']==='yes') $profile['auth_message_requests']=true;
        if($profile['auth_message_requests']==='no') $profile['auth_message_requests']=false;

        $profile['g726nonstandard']=self::getValue($v, ';g726nonstandard', false);
        if($profile['g726nonstandard']==='yes') $profile['g726nonstandard']=true;
        if($profile['g726nonstandard']==='no') $profile['g726nonstandard']=false;

        $profile['outboundproxy']=self::getValue($v, ';outboundproxy', '');
        $profile['supportpath']=self::getValue($v, ';supportpath', false);
        if($profile['supportpath']==='yes') $profile['supportpath']=true;
        if($profile['supportpath']==='no') $profile['supportpath']=false;

        $profile['rtsavepath']=self::getValue($v, ';rtsavepath', false);
        if($profile['rtsavepath']==='yes') $profile['rtsavepath']=true;
        if($profile['rtsavepath']==='no') $profile['rtsavepath']=false;

        $profile['matchexternaddrlocally']=self::getValue($v, ';matchexternaddrlocally', false);
        if($profile['matchexternaddrlocally']==='yes') $profile['matchexternaddrlocally']=true;
        if($profile['matchexternaddrlocally']==='no') $profile['matchexternaddrlocally']=false;

        $profile['dynamic_exclude_static']=self::getValue($v, ';dynamic_exclude_static', false);
        if($profile['dynamic_exclude_static']==='yes') $profile['dynamic_exclude_static']=true;
        if($profile['dynamic_exclude_static']==='no') $profile['dynamic_exclude_static']=false;

        $profile['contactdeny']=self::getValue($v, ';contactdeny', array());
        if(!is_array($profile['contactdeny'])) $profile['contactdeny']=array($profile['contactdeny']);
        $profile['contactpermit']=self::getValue($v, ';contactpermit', array());
        if(!is_array($profile['contactpermit'])) $profile['contactpermit']=array($profile['contactpermit']);
        $profile['contactacl']=self::getValue($v, ';contactacl', '');
        $profile['rtp_engine']=self::getValue($v, ';rtp_engine', 'asterisk');
        $profile['regcontext']=self::getValue($v, ';regcontext', '');
        $profile['regextenonqualify']=self::getValue($v, ';regextenonqualify', false);
        if($profile['regextenonqualify']==='yes') $profile['regextenonqualify']=true;
        if($profile['regextenonqualify']==='no') $profile['regextenonqualify']=false;

        $profile['legacy_useroption_parsing']=self::getValue($v, ';legacy_useroption_parsing', false);
        if($profile['legacy_useroption_parsing']==='yes') $profile['legacy_useroption_parsing']=true;
        if($profile['legacy_useroption_parsing']==='no') $profile['legacy_useroption_parsing']=false;

        $profile['send_diversion']=self::getValue($v, ';send_diversion', true);
        if($profile['send_diversion']==='yes') $profile['send_diversion']=true;
        if($profile['send_diversion']==='no') $profile['send_diversion']=false;

        $profile['shrinkcallerid']=self::getValue($v, ';shrinkcallerid', true);
        if($profile['shrinkcallerid']==='yes') $profile['shrinkcallerid']=true;
        if($profile['shrinkcallerid']==='no') $profile['shrinkcallerid']=false;

        $profile['use_q850_reason']=self::getValue($v, ';use_q850_reason', false);
        if($profile['use_q850_reason']==='yes') $profile['use_q850_reason']=true;
        if($profile['use_q850_reason']==='no') $profile['use_q850_reason']=false;

        $profile['refer_addheaders']=self::getValue($v, ';refer_addheaders', true);
        if($profile['refer_addheaders']==='yes') $profile['refer_addheaders']=true;
        if($profile['refer_addheaders']==='no') $profile['refer_addheaders']=false;

        $profile['autocreatepeer']=self::getValue($v, ';autocreatepeer', false);
        if($profile['autocreatepeer']==='yes') $profile['autocreatepeer']=true;
        if($profile['autocreatepeer']==='no') $profile['autocreatepeer']=false;

        $profile['tlsdontverifyserver']=self::getValue($v, ';tlsdontverifyserver', false);
        if($profile['tlsdontverifyserver']==='yes') $profile['tlsdontverifyserver']=true;
        if($profile['tlsdontverifyserver']==='no') $profile['tlsdontverifyserver']=false;

        $profile['tlscipher']=self::getValue($v, ';tlscipher', '');
        $profile['tlsclientmethod']=self::getValue($v, ';tlsclientmethod', 'sslv2');
        $profile['t1min']=self::getValue($v, ';t1min', '100');
        $profile['timert1']=self::getValue($v, ';timert1', '500');
        $profile['timerb']=self::getValue($v, ';timerb', '32000');
        $profile['rtptimeout']=self::getValue($v, ';rtptimeout', '60');
        $profile['rtpholdtimeout']=self::getValue($v, ';rtpholdtimeout', '300');
        $profile['rtpkeepalive']=self::getValue($v, ';rtpkeepalive', '0');
        $profile['session-timers']=self::getValue($v, ';session-timers', 'accept');
        $profile['session-expires']=self::getValue($v, ';session-expires', '1800');
        $profile['session-minse']=self::getValue($v, ';session-minse', '90');
        $profile['session-refresher']=self::getValue($v, ';session-refresher', 'uac');
        $profile['sipdebug']=self::getValue($v, ';sipdebug', false);
        if($profile['sipdebug']==='yes') $profile['sipdebug']=true;
        if($profile['sipdebug']==='no') $profile['sipdebug']=false;

        $profile['recordhistory']=self::getValue($v, ';recordhistory', false);
        if($profile['recordhistory']==='yes') $profile['recordhistory']=true;
        if($profile['recordhistory']==='no') $profile['recordhistory']=false;

        $profile['dumphistory']=self::getValue($v, ';dumphistory', false);
        if($profile['dumphistory']==='yes') $profile['dumphistory']=true;
        if($profile['dumphistory']==='no') $profile['dumphistory']=false;

        $profile['allowsubscribe']=self::getValue($v, ';allowsubscribe', true);
        if($profile['allowsubscribe']==='yes') $profile['allowsubscribe']=true;
        if($profile['allowsubscribe']==='no') $profile['allowsubscribe']=false;

        $profile['subscribecontext']=self::getValue($v, ';subscribecontext', 'default');
        $profile['notifyringing']=self::getValue($v, ';notifyringing', true);
        if($profile['notifyringing']==='yes') $profile['notifyringing']=true;
        if($profile['notifyringing']==='no') $profile['notifyringing']=false;

        $profile['notifyhold']=self::getValue($v, ';notifyhold', false);
        if($profile['notifyhold']==='yes') $profile['notifyhold']=true;
        if($profile['notifyhold']==='no') $profile['notifyhold']=false;

        $profile['notifycid']=self::getValue($v, ';notifycid', false);
        if($profile['notifycid']==='yes') $profile['notifycid']=true;
        if($profile['notifycid']==='no') $profile['notifycid']=false;

        $profile['callcounter']=self::getValue($v, ';callcounter', true);
        if($profile['callcounter']==='yes') $profile['callcounter']=true;
        if($profile['callcounter']==='no') $profile['callcounter']=false;

        $profile['t38pt_udptl']=self::getValue($v, ';t38pt_udptl', false);
        if($profile['t38pt_udptl']==='yes') $profile['t38pt_udptl']=true;
        if($profile['t38pt_udptl']==='no') $profile['t38pt_udptl']=false;

        $profile['faxdetect']=self::getValue($v, ';faxdetect', false);
        if($profile['faxdetect']==='yes') $profile['faxdetect']=true;
        if($profile['faxdetect']==='no') $profile['faxdetect']=false;

        $profile['registertimeout']=self::getValue($v, ';registertimeout', '20');
        $profile['registerattempts']=self::getValue($v, ';registerattempts', '0');
        $profile['register_retry_403']=self::getValue($v, ';register_retry_403', false);
        if($profile['register_retry_403']==='yes') $profile['register_retry_403']=true;
        if($profile['register_retry_403']==='no') $profile['register_retry_403']=false;

        $profile['mwi']=self::getValue($v, ';mwi', array());
        if(!is_array($profile['mwi'])) $profile['mwi']=array($profile['mwi']);
        $profile['localnet']=self::getValue($v, ';localnet', array());
        if(!is_array($profile['localnet'])) $profile['localnet']=array($profile['localnet']);
        $profile['externaddr']=self::getValue($v, ';externaddr', '');
        $profile['externtcpport']=self::getValue($v, ';externtcpport', '');
        $profile['externtlsport']=self::getValue($v, ';externtlsport', '');
        $profile['externhost']=self::getValue($v, ';externhost', '');
        $profile['externrefresh']=self::getValue($v, ';externrefresh', '180');
        $profile['media_address']=self::getValue($v, ';media_address', '');
        $profile['subscribe_network_change_event']=self::getValue($v, ';subscribe_network_change_event', true);
        if($profile['subscribe_network_change_event']==='yes') $profile['subscribe_network_change_event']=true;
        if($profile['subscribe_network_change_event']==='no') $profile['subscribe_network_change_event']=false;

        $profile['icesupport']=self::getValue($v, ';icesupport', false);
        if($profile['icesupport']==='yes') $profile['icesupport']=true;
        if($profile['icesupport']==='no') $profile['icesupport']=false;

        $profile['directmedia']=self::getValue($v, ';directmedia', 'yes');
        $profile['directrtpsetup']=self::getValue($v, ';directrtpsetup', false);
        if($profile['directrtpsetup']==='yes') $profile['directrtpsetup']=true;
        if($profile['directrtpsetup']==='no') $profile['directrtpsetup']=false;

        $profile['directmediadeny']=self::getValue($v, ';directmediadeny', array());
        if(!is_array($profile['directmediadeny'])) $profile['directmediadeny']=array($profile['directmediadeny']);
        $profile['directmediapermit']=self::getValue($v, ';directmediapermit', array());
        if(!is_array($profile['directmediapermit'])) $profile['directmediapermit']=array($profile['directmediapermit']);
        $profile['directmediaacl']=self::getValue($v, ';directmediaacl', '');
        $profile['ignoresdpversion']=self::getValue($v, ';ignoresdpversion', false);
        if($profile['ignoresdpversion']==='yes') $profile['ignoresdpversion']=true;
        if($profile['ignoresdpversion']==='no') $profile['ignoresdpversion']=false;

        $profile['sdpsession']=self::getValue($v, ';sdpsession', 'Asterisk PBX');
        $profile['sdpowner']=self::getValue($v, ';sdpowner', 'root');
        $profile['encryption']=self::getValue($v, ';encryption', false);
        if($profile['encryption']==='yes') $profile['encryption']=true;
        if($profile['encryption']==='no') $profile['encryption']=false;

        $profile['encryption_taglen']=self::getValue($v, ';encryption_taglen', '80');
        $profile['avpf']=self::getValue($v, ';avpf', true);
        if($profile['avpf']==='yes') $profile['avpf']=true;
        if($profile['avpf']==='no') $profile['avpf']=false;

        $profile['force_avp']=self::getValue($v, ';force_avp', false);
        if($profile['force_avp']==='yes') $profile['force_avp']=true;
        if($profile['force_avp']==='no') $profile['force_avp']=false;

        $profile['rtcachefriends']=self::getValue($v, ';rtcachefriends', false);
        if($profile['rtcachefriends']==='yes') $profile['rtcachefriends']=true;
        if($profile['rtcachefriends']==='no') $profile['rtcachefriends']=false;

        $profile['rtsavesysname']=self::getValue($v, ';rtsavesysname', false);
        if($profile['rtsavesysname']==='yes') $profile['rtsavesysname']=true;
        if($profile['rtsavesysname']==='no') $profile['rtsavesysname']=false;

        $profile['rtupdate']=self::getValue($v, ';rtupdate', true);
        if($profile['rtupdate']==='yes') $profile['rtupdate']=true;
        if($profile['rtupdate']==='no') $profile['rtupdate']=false;

        $profile['rtautoclear']=self::getValue($v, ';rtautoclear', true);
        if($profile['rtautoclear']==='yes') $profile['rtautoclear']=true;
        if($profile['rtautoclear']==='no') $profile['rtautoclear']=false;

        $profile['ignoreregexpire']=self::getValue($v, ';ignoreregexpire', false);
        if($profile['ignoreregexpire']==='yes') $profile['ignoreregexpire']=true;
        if($profile['ignoreregexpire']==='no') $profile['ignoreregexpire']=false;

        $profile['domain']=self::getValue($v, ';domain', array());
        if(!is_array($profile['domain'])) $profile['domain']=array($profile['domain']);
        $profile['allowexternaldomains']=self::getValue($v, ';allowexternaldomains', false);
        if($profile['allowexternaldomains']==='yes') $profile['allowexternaldomains']=true;
        if($profile['allowexternaldomains']==='no') $profile['allowexternaldomains']=false;

        $profile['autodomain']=self::getValue($v, ';autodomain', false);
        if($profile['autodomain']==='yes') $profile['autodomain']=true;
        if($profile['autodomain']==='no') $profile['autodomain']=false;

        $profile['fromdomain']=self::getValue($v, ';fromdomain', '');
        $profile['snom_aoc_enabled']=self::getValue($v, ';snom_aoc_enabled', false);
        if($profile['snom_aoc_enabled']==='yes') $profile['snom_aoc_enabled']=true;
        if($profile['snom_aoc_enabled']==='no') $profile['snom_aoc_enabled']=false;

        $profile['jbenable']=self::getValue($v, ';jbenable', false);
        if($profile['jbenable']==='yes') $profile['jbenable']=true;
        if($profile['jbenable']==='no') $profile['jbenable']=false;

        $profile['jbforce']=self::getValue($v, ';jbforce', false);
        if($profile['jbforce']==='yes') $profile['jbforce']=true;
        if($profile['jbforce']==='no') $profile['jbforce']=false;

        $profile['jbmaxsize']=self::getValue($v, ';jbmaxsize', '200');
        $profile['jbresyncthreshold']=self::getValue($v, ';jbresyncthreshold', '1000');
        $profile['jbimpl']=self::getValue($v, ';jbimpl', 'fixed');
        $profile['jbtargetextra']=self::getValue($v, ';jbtargetextra', '40');
        $profile['jblog']=self::getValue($v, ';jblog', false);
        if($profile['jblog']==='yes') $profile['jblog']=true;
        if($profile['jblog']==='no') $profile['jblog']=false;

        $profile['auth']=self::getValue($v, ';auth', '');
        $profile['transport']=self::getValue($v, ';transport', '');
        if($profile['transport']=='') $profile['transport']=null;
        else $profile['transport']=explode(',', $profile['transport']);
        $profile['context'] = self::getValue($v, ';context', 'default');
        $profile['disallow'] = self::getValue($v, ';disallow', array());
        $profile['allow'] = self::getValue($v, ';allow', array());
        if(!is_array($profile['disallow'])) $profile['disallow'] = array($profile['disallow']);
        if(!is_array($profile['allow'])) $profile['allow'] = array($profile['allow']);
        if(count($profile['disallow'])==0) {
          $profile['allow']=array_merge($profile['allow'],array('alaw','ulaw','gsm','h263'));
        }
        $profile['nat'] = self::getValue($v, ';nat', '');

        $result['driver']=$profile;
        $result['codecs'] = array();
        $codec = getModuleByNameSpace('core/codecs');
        $codecs = ($codec)?$codec->getByClass():array();
        foreach($codecs as $info) {
          $result['codecs'][]=array('text'=>$info['name'], 'id'=>$info['class']);
        }
        $result['transport']=array(array('id' => 'udp', 'text' => 'UDP'));
        if($profile['tcpenable']) $result['transport'][]=array('id' => 'tcp', 'text' => 'TCP');
        if($profile['tlsenable']) $result['transport'][]=array('id' => 'tls', 'text' => 'TLS');
      } break;
      case "sipdriver-set": {
        if(checkPriv('settings_writer')) {
        $k = 'general';
        $reader = new \Piwik\Ini\ExtenReader();
        $data = $reader->readFile('/etc/asterisk/sip.conf');
        $comments = $reader->readComments('/etc/asterisk/sip.conf');
        $writer = new \Piwik\Ini\ExtenWriter();
        if(!isset($_POST['disallow'])) $_POST['disallow']=array();
        self::setSectionValue($data, 'general', ';disallow', $_POST['disallow']);
        if(!isset($_POST['allow'])) $_POST['allow']=array();
        self::setSectionValue($data, 'general', ';allow', $_POST['allow']);

        if(isset($_POST['allowguest'])) self::setSectionValue($data, 'general', ';allowguest', $_POST['allowguest']); // ''
        if(isset($_POST['match_auth_username'])) self::setSectionValue($data, 'general', ';match_auth_username', $_POST['match_auth_username']); // ''
        if(isset($_POST['allowoverlap'])) self::setSectionValue($data, 'general', ';allowoverlap', $_POST['allowoverlap']); // ''
        if(isset($_POST['allowtransfer'])) self::setSectionValue($data, 'general', ';allowtransfer', $_POST['allowtransfer']); // ''
        if(isset($_POST['realm'])) self::setSectionValue($data, 'general', ';realm', $_POST['realm']); // ''
        if(isset($_POST['domainasrealm'])) self::setSectionValue($data, 'general', ';domainasrealm', $_POST['domainasrealm']); // ''
        if(isset($_POST['recordonfeature'])) self::setSectionValue($data, 'general', ';recordonfeature', $_POST['recordonfeature']); // ''
        if(isset($_POST['recordofffeature'])) self::setSectionValue($data, 'general', ';recordoffeature', $_POST['recordofffeature']); // ''
        if(isset($_POST['bindaddr'])) self::setSectionValue($data, 'general', ';bindaddr', $_POST['bindaddr']); // ''
        if(isset($_POST['udpbindaddr'])) self::setSectionValue($data, 'general', ';udpbindaddr', $_POST['udpbindaddr']); // ''
        if(isset($_POST['tcpbindaddr'])) self::setSectionValue($data, 'general', ';tcpbindaddr', $_POST['tcpbindaddr']); // ''
        if(isset($_POST['tlsbindaddr'])) self::setSectionValue($data, 'general', ';tlsbindaddr', $_POST['tlsbindaddr']); // ''
        if(isset($_POST['tcpenable'])) self::setSectionValue($data, 'general', ';tcpenable', ($_POST['tcpenable']=='true')?'yes':(($_POST['tcpenable']=='false')?'no':'')); // false
        if(isset($_POST['tlsenable'])) self::setSectionValue($data, 'general', ';tlsenable', ($_POST['tlsenable']=='true')?'yes':(($_POST['tlsenable']=='false')?'no':'')); // false
        if(isset($_POST['tcpauthtimeout'])) self::setSectionValue($data, 'general', ';tcpauthtimeout', $_POST['tcpauthtimeout']); // ''
        if(isset($_POST['tcpauthlimit'])) self::setSectionValue($data, 'general', ';tcpauthlimit', $_POST['tcpauthlimit']); // ''
        if(isset($_POST['websocket_enabled'])) self::setSectionValue($data, 'general', ';websocket_enabled', $_POST['websocket_enabled']); // ''
        if(isset($_POST['websocket_write_timeout'])) self::setSectionValue($data, 'general', ';websocket_write_timeout', $_POST['websocket_write_timeout']); // ''
        if(isset($_POST['srvlookup'])) self::setSectionValue($data, 'general', ';srvlookup', ($_POST['srvlookup']=='true')?'yes':(($_POST['srvlookup']=='false')?'no':'')); // true
        if(isset($_POST['pedantic'])) self::setSectionValue($data, 'general', ';pedantic', ($_POST['pedantic']=='true')?'yes':(($_POST['pedantic']=='false')?'no':'')); // true
        if(isset($_POST['tos_sip'])) self::setSectionValue($data, 'general', ';tos_sip', $_POST['tos_sip']); // 'cs3'
        if(isset($_POST['tos_audio'])) self::setSectionValue($data, 'general', ';tos_audio', $_POST['tos_audio']); // 'ef'
        if(isset($_POST['tos_video'])) self::setSectionValue($data, 'general', ';tos_video', $_POST['tos_video']); // 'af41'
        if(isset($_POST['tos_text'])) self::setSectionValue($data, 'general', ';tos_text', $_POST['tos_text']); // 'af41'
        if(isset($_POST['cos_sip'])) self::setSectionValue($data, 'general', ';cos_sip', $_POST['cos_sip']); // '3'
        if(isset($_POST['cos_audio'])) self::setSectionValue($data, 'general', ';cos_audio', $_POST['cos_audio']); // '5'
        if(isset($_POST['cos_video'])) self::setSectionValue($data, 'general', ';cos_video', $_POST['cos_video']); // '4'
        if(isset($_POST['cos_text'])) self::setSectionValue($data, 'general', ';cos_text', $_POST['cos_text']); // '3'
        if(isset($_POST['maxexpiry'])) self::setSectionValue($data, 'general', ';maxexpiry', $_POST['maxexpiry']); // '3600'
        if(isset($_POST['minexpiry'])) self::setSectionValue($data, 'general', ';minexpiry', $_POST['minexpiry']); // '60'
        if(isset($_POST['defaultexpiry'])) self::setSectionValue($data, 'general', ';defaultexpiry', $_POST['defaultexpiry']); // '120'
        if(isset($_POST['submaxexpiry'])) self::setSectionValue($data, 'general', ';submaxexpiry', $_POST['submaxexpiry']); // '3600'
        if(isset($_POST['subminexpiry'])) self::setSectionValue($data, 'general', ';subminexpiry', $_POST['subminexpiry']); // '60'
        if(isset($_POST['mwiexpiry'])) self::setSectionValue($data, 'general', ';mwiexpiry', $_POST['mwiexpiry']); // '3600'
        if(isset($_POST['maxforwards'])) self::setSectionValue($data, 'general', ';maxforwards', $_POST['maxforwards']); // '70'
        if(isset($_POST['qualifyfreq'])) self::setSectionValue($data, 'general', ';qualifyfreq', $_POST['qualifyfreq']); // '60'
        if(isset($_POST['qualifygap'])) self::setSectionValue($data, 'general', ';qualifygap', $_POST['qualifygap']); // '100'
        if(isset($_POST['qualifypeers'])) self::setSectionValue($data, 'general', ';qualifypeers', $_POST['qualifypeers']); // '1'
        if(isset($_POST['keepalive'])) self::setSectionValue($data, 'general', ';keepalive', $_POST['keepalive']); // '60'
        if(isset($_POST['notifymimetype'])) self::setSectionValue($data, 'general', ';notifymimetype', $_POST['notifymimetype']); // 'text/plain'
        if(isset($_POST['buggymwi'])) self::setSectionValue($data, 'general', ';buggymwi', ($_POST['buggymwi']=='true')?'yes':(($_POST['buggymwi']=='false')?'no':'')); // false
        if(isset($_POST['mwi_from'])) self::setSectionValue($data, 'general', ';mwi_from', $_POST['mwi_from']); // ''
        if(isset($_POST['vmexten'])) self::setSectionValue($data, 'general', ';vmexten', $_POST['vmexten']); // 'asterisk'
        if(isset($_POST['preferred_codec_only'])) self::setSectionValue($data, 'general', ';preferred_codec_only', ($_POST['preferred_codec_only']=='true')?'yes':(($_POST['preferred_codec_only']=='false')?'no':'')); // true
        if(isset($_POST['autoframing'])) self::setSectionValue($data, 'general', ';autoframing', ($_POST['autoframing']=='true')?'yes':(($_POST['autoframing']=='false')?'no':'')); // false
        if(isset($_POST['mohinterpret'])) self::setSectionValue($data, 'general', ';mohinterpret', $_POST['mohinterpret']); // 'default'
        if(isset($_POST['mohsuggest'])) self::setSectionValue($data, 'general', ';mohsuggest', $_POST['mohsuggest']); // 'default'
        if(isset($_POST['parkinglot'])) self::setSectionValue($data, 'general', ';parkinglot', $_POST['parkinglot']); // 'default'
        if(isset($_POST['language'])) self::setSectionValue($data, 'general', ';language', $_POST['language']); // 'ru'
        if(isset($_POST['tonezone'])) self::setSectionValue($data, 'general', ';tonezone', $_POST['tonezone']); // 'utc'
        if(isset($_POST['relaxdtmf'])) self::setSectionValue($data, 'general', ';relaxdtmf', ($_POST['relaxdtmf']=='true')?'yes':(($_POST['relaxdtmf']=='false')?'no':'')); // false
        if(isset($_POST['trustrpid'])) self::setSectionValue($data, 'general', ';trustrpid', ($_POST['trustrpid']=='true')?'yes':(($_POST['trustrpid']=='false')?'no':'')); // false
        if(isset($_POST['sendrpid'])) self::setSectionValue($data, 'general', ';sendrpid', ($_POST['sendrpid']=='true')?'yes':(($_POST['sendrpid']=='false')?'no':'')); // false
        if(isset($_POST['rpid_update'])) self::setSectionValue($data, 'general', ';rpid_update', ($_POST['rpid_update']=='true')?'yes':(($_POST['rpid_update']=='false')?'no':'')); // false
        if(isset($_POST['trust_id_outbound'])) self::setSectionValue($data, 'general', ';trust_id_outbound', ($_POST['trust_id_outbound']=='true')?'yes':(($_POST['trust_id_outbound']=='false')?'no':'')); // false
        if(isset($_POST['prematuremedia'])) self::setSectionValue($data, 'general', ';prematuremedia', ($_POST['prematuremedia']=='true')?'yes':(($_POST['prematuremedia']=='false')?'no':'')); // true
        if(isset($_POST['progressinband'])) self::setSectionValue($data, 'general', ';progressinband', ($_POST['progressinband']=='true')?'yes':(($_POST['progressinband']=='false')?'no':'')); // false
        if(isset($_POST['useragent'])) self::setSectionValue($data, 'general', ';useragent', $_POST['useragent']); // 'Asterisk PBX'
        if(isset($_POST['promiscredir'])) self::setSectionValue($data, 'general', ';promiscredir', ($_POST['promiscredir']=='true')?'yes':(($_POST['promiscredir']=='false')?'no':'')); // false
        if(isset($_POST['usereqphone'])) self::setSectionValue($data, 'general', ';usereqphone', ($_POST['usereqphone']=='true')?'yes':(($_POST['usereqphone']=='false')?'no':'')); // false
        if(isset($_POST['dtmfmode'])) self::setSectionValue($data, 'general', ';dtmfmode', $_POST['dtmfmode']); // 'rfc2833'
        if(isset($_POST['compactheaders'])) self::setSectionValue($data, 'general', ';compactheaders', ($_POST['compactheaders']=='true')?'yes':(($_POST['compactheaders']=='false')?'no':'')); // false
        if(isset($_POST['videosupport'])) self::setSectionValue($data, 'general', ';videosupport', ($_POST['videosupport']=='true')?'yes':(($_POST['videosupport']=='false')?'no':'')); // false
        if(isset($_POST['textsupport'])) self::setSectionValue($data, 'general', ';textsupport', ($_POST['textsupport']=='true')?'yes':(($_POST['textsupport']=='false')?'no':'')); // false
        if(isset($_POST['maxcallbitrate'])) self::setSectionValue($data, 'general', ';maxcallbitrate', $_POST['maxcallbitrate']); // '384'
        if(isset($_POST['authfailureevents'])) self::setSectionValue($data, 'general', ';authfailureevents', ($_POST['authfailureevents']=='true')?'yes':(($_POST['authfailureevents']=='false')?'no':'')); // false
        if(isset($_POST['alwaysauthreject'])) self::setSectionValue($data, 'general', ';alwaysauthreject', ($_POST['alwaysauthreject']=='true')?'yes':(($_POST['alwaysauthreject']=='false')?'no':'')); // true
        if(isset($_POST['auth_options_requests'])) self::setSectionValue($data, 'general', ';auth_options_requests', ($_POST['auth_options_requests']=='true')?'yes':(($_POST['auth_options_requests']=='false')?'no':'')); // false
        if(isset($_POST['accept_outofcall_message'])) self::setSectionValue($data, 'general', ';accept_outofcall_message', ($_POST['accept_outofcall_message']=='true')?'yes':(($_POST['accept_outofcall_message']=='false')?'no':'')); // true
        if(isset($_POST['outofcall_message_context'])) self::setSectionValue($data, 'general', ';outofcall_message_context', $_POST['outofcall_message_context']); // 'messages'
        if(isset($_POST['auth_message_requests'])) self::setSectionValue($data, 'general', ';auth_message_requests', ($_POST['auth_message_requests']=='true')?'yes':(($_POST['auth_message_requests']=='false')?'no':'')); // true
        if(isset($_POST['g726nonstandard'])) self::setSectionValue($data, 'general', ';g726nonstandard', ($_POST['g726nonstandard']=='true')?'yes':(($_POST['g726nonstandard']=='false')?'no':'')); // false
        if(isset($_POST['outboundproxy'])) self::setSectionValue($data, 'general', ';outboundproxy', $_POST['outboundproxy']); // ''
        if(isset($_POST['supportpath'])) self::setSectionValue($data, 'general', ';supportpath', ($_POST['supportpath']=='true')?'yes':(($_POST['supportpath']=='false')?'no':'')); // false
        if(isset($_POST['rtsavepath'])) self::setSectionValue($data, 'general', ';rtsavepath', ($_POST['rtsavepath']=='true')?'yes':(($_POST['rtsavepath']=='false')?'no':'')); // false
        if(isset($_POST['matchexternaddrlocally'])) self::setSectionValue($data, 'general', ';matchexternaddrlocally', ($_POST['matchexternaddrlocally']=='true')?'yes':(($_POST['matchexternaddrlocally']=='false')?'no':'')); // false
        if(isset($_POST['dynamic_exclude_static'])) self::setSectionValue($data, 'general', ';dynamic_exclude_static', ($_POST['dynamic_exclude_static']=='true')?'yes':(($_POST['dynamic_exclude_static']=='false')?'no':'')); // false
        if(!isset($_POST['contactdeny'])) $_POST['contactdeny']=array();
        self::setSectionValue($data, 'general', ';contactdeny', $_POST['contactdeny']); // array()
        if(!isset($_POST['contactpermit'])) $_POST['contactpermit']=array();
        self::setSectionValue($data, 'general', ';contactpermit', $_POST['contactpermit']); // array()
        if(isset($_POST['contactacl'])) self::setSectionValue($data, 'general', ';contactacl', $_POST['contactacl']); // ''
        if(isset($_POST['rtp_engine'])) self::setSectionValue($data, 'general', ';rtp_engine', $_POST['rtp_engine']); // 'asterisk'
        if(isset($_POST['regcontext'])) self::setSectionValue($data, 'general', ';regcontext', $_POST['regcontext']); // ''
        if(isset($_POST['regextenonqualify'])) self::setSectionValue($data, 'general', ';regextenonqualify', ($_POST['regextenonqualify']=='true')?'yes':(($_POST['regextenonqualify']=='false')?'no':'')); // false
        if(isset($_POST['legacy_useroption_parsing'])) self::setSectionValue($data, 'general', ';legacy_useroption_parsing', ($_POST['legacy_useroption_parsing']=='true')?'yes':(($_POST['legacy_useroption_parsing']=='false')?'no':'')); // false
        if(isset($_POST['send_diversion'])) self::setSectionValue($data, 'general', ';send_diversion', ($_POST['send_diversion']=='true')?'yes':(($_POST['send_diversion']=='false')?'no':'')); // true
        if(isset($_POST['shrinkcallerid'])) self::setSectionValue($data, 'general', ';shrinkcallerid', ($_POST['shrinkcallerid']=='true')?'yes':(($_POST['shrinkcallerid']=='false')?'no':'')); // true
        if(isset($_POST['use_q850_reason'])) self::setSectionValue($data, 'general', ';use_q850_reason', ($_POST['use_q850_reason']=='true')?'yes':(($_POST['use_q850_reason']=='false')?'no':'')); // false
        if(isset($_POST['refer_addheaders'])) self::setSectionValue($data, 'general', ';refer_addheaders', ($_POST['refer_addheaders']=='true')?'yes':(($_POST['refer_addheaders']=='false')?'no':'')); // true
        if(isset($_POST['autocreatepeer'])) self::setSectionValue($data, 'general', ';autocreatepeer', ($_POST['autocreatepeer']=='true')?'yes':(($_POST['autocreatepeer']=='false')?'no':'')); // false
        if(isset($_POST['tlsdontverifyserver'])) self::setSectionValue($data, 'general', ';tlsdontverifyserver', ($_POST['tlsdontverifyserver']=='true')?'yes':(($_POST['tlsdontverifyserver']=='false')?'no':'')); // false
        if(isset($_POST['tlscipher'])) self::setSectionValue($data, 'general', ';tlscipher', $_POST['tlscipher']); // ''
        if(isset($_POST['tlsclientmethod'])) self::setSectionValue($data, 'general', ';tlsclientmethod', $_POST['tlsclientmethod']); // 'tlsv1'
        if(isset($_POST['t1min'])) self::setSectionValue($data, 'general', ';t1min', $_POST['t1min']); // '100'
        if(isset($_POST['timert1'])) self::setSectionValue($data, 'general', ';timert1', $_POST['timert1']); // '500'
        if(isset($_POST['timerb'])) self::setSectionValue($data, 'general', ';timerb', $_POST['timerb']); // '32000'
        if(isset($_POST['rtptimeout'])) self::setSectionValue($data, 'general', ';rtptimeout', $_POST['rtptimeout']); // '60'
        if(isset($_POST['rtpholdtimeout'])) self::setSectionValue($data, 'general', ';rtpholdtimeout', $_POST['rtpholdtimeout']); // '300'
        if(isset($_POST['rtpkeepalive'])) self::setSectionValue($data, 'general', ';rtpkeepalive', $_POST['rtpkeepalive']); // '0'
        if(isset($_POST['session-timers'])) self::setSectionValue($data, 'general', ';session-timers', $_POST['session-timers']); // 'accept'
        if(isset($_POST['session-expires'])) self::setSectionValue($data, 'general', ';session-expires', $_POST['session-expires']); // '1800'
        if(isset($_POST['session-minse'])) self::setSectionValue($data, 'general', ';session-minse', $_POST['session-minse']); // '90'
        if(isset($_POST['session-refresher'])) self::setSectionValue($data, 'general', ';session-refresher', $_POST['session-refresher']); // 'uac'
        if(isset($_POST['sipdebug'])) self::setSectionValue($data, 'general', ';sipdebug', ($_POST['sipdebug']=='true')?'yes':(($_POST['sipdebug']=='false')?'no':'')); // false
        if(isset($_POST['recordhistory'])) self::setSectionValue($data, 'general', ';recordhistory', ($_POST['recordhistory']=='true')?'yes':(($_POST['recordhistory']=='false')?'no':'')); // false
        if(isset($_POST['dumphistory'])) self::setSectionValue($data, 'general', ';dumphistory', ($_POST['dumphistory']=='true')?'yes':(($_POST['dumphistory']=='false')?'no':'')); // false
        if(isset($_POST['allowsubscribe'])) self::setSectionValue($data, 'general', ';allowsubscribe', ($_POST['allowsubscribe']=='true')?'yes':(($_POST['allowsubscribe']=='false')?'no':'')); // true
        if(isset($_POST['subscribecontext'])) self::setSectionValue($data, 'general', ';subscribecontext', $_POST['subscribecontext']); // 'default'
        if(isset($_POST['notifyringing'])) self::setSectionValue($data, 'general', ';notifyringing', ($_POST['notifyringing']=='true')?'yes':(($_POST['notifyringing']=='false')?'no':'')); // true
        if(isset($_POST['notifyhold'])) self::setSectionValue($data, 'general', ';notifyhold', ($_POST['notifyhold']=='true')?'yes':(($_POST['notifyhold']=='false')?'no':'')); // false
        if(isset($_POST['notifycid'])) self::setSectionValue($data, 'general', ';notifycid', ($_POST['notifycid']=='true')?'yes':(($_POST['notifycid']=='false')?'no':'')); // false
        if(isset($_POST['callcounter'])) self::setSectionValue($data, 'general', ';callcounter', ($_POST['callcounter']=='true')?'yes':(($_POST['callcounter']=='false')?'no':'')); // true
        if(isset($_POST['t38pt_udptl'])) self::setSectionValue($data, 'general', ';t38pt_udptl', ($_POST['t38pt_udptl']=='true')?'yes':(($_POST['t38pt_udptl']=='false')?'no':'')); // false
        if(isset($_POST['faxdetect'])) self::setSectionValue($data, 'general', ';faxdetect', ($_POST['faxdetect']=='true')?'yes':(($_POST['faxdetect']=='false')?'no':'')); // false
        if(isset($_POST['registertimeout'])) self::setSectionValue($data, 'general', ';registertimeout', $_POST['registertimeout']); // '20'
        if(isset($_POST['registerattempts'])) self::setSectionValue($data, 'general', ';registerattempts', $_POST['registerattempts']); // '0'
        if(isset($_POST['register_retry_403'])) self::setSectionValue($data, 'general', ';register_retry_403', ($_POST['register_retry_403']=='true')?'yes':(($_POST['register_retry_403']=='false')?'no':'')); // false
        if(!isset($_POST['mwi'])) $_POST['mwi']=array();
        self::setSectionValue($data, 'general', ';mwi', $_POST['mwi']); // array()
        if(!isset($_POST['localnet'])) $_POST['localnet']=array();
        self::setSectionValue($data, 'general', ';localnet', $_POST['localnet']); // array()
        if(isset($_POST['externaddr'])) self::setSectionValue($data, 'general', ';externaddr', $_POST['externaddr']); // ''
        if(isset($_POST['externtcpport'])) self::setSectionValue($data, 'general', ';externtcpport', $_POST['externtcpport']); // ''
        if(isset($_POST['externtlsport'])) self::setSectionValue($data, 'general', ';externtlsport', $_POST['externtlsport']); // ''
        if(isset($_POST['externhost'])) self::setSectionValue($data, 'general', ';externhost', $_POST['externhost']); // ''
        if(isset($_POST['externrefresh'])) self::setSectionValue($data, 'general', ';externrefresh', $_POST['externrefresh']); // '180'
        if(isset($_POST['media_address'])) self::setSectionValue($data, 'general', ';media_address', $_POST['media_address']); // ''
        if(isset($_POST['subscribe_network_change_event'])) self::setSectionValue($data, 'general', ';subscribe_network_change_event', ($_POST['subscribe_network_change_event']=='true')?'yes':(($_POST['subscribe_network_change_event']=='false')?'no':'')); // true
        if(isset($_POST['icesupport'])) self::setSectionValue($data, 'general', ';icesupport', ($_POST['icesupport']=='true')?'yes':(($_POST['icesupport']=='false')?'no':'')); // false
        if(isset($_POST['directmedia'])) self::setSectionValue($data, 'general', ';directmedia', $_POST['directmedia']); // 'yes'
        if(isset($_POST['directrtpsetup'])) self::setSectionValue($data, 'general', ';directrtpsetup', ($_POST['directrtpsetup']=='true')?'yes':(($_POST['directrtpsetup']=='false')?'no':'')); // false
        if(!isset($_POST['directmediadeny'])) $_POST['directmediadeny']=array();
        self::setSectionValue($data, 'general', ';directmediadeny', $_POST['directmediadeny']); // array()
        if(!isset($_POST['directmediapermit'])) $_POST['directmediapermit']=array();
        self::setSectionValue($data, 'general', ';directmediapermit', $_POST['directmediapermit']); // array()
        if(isset($_POST['directmediaacl'])) self::setSectionValue($data, 'general', ';directmediaacl', $_POST['directmediaacl']); // ''
        if(isset($_POST['ignoresdpversion'])) self::setSectionValue($data, 'general', ';ignoresdpversion', ($_POST['ignoresdpversion']=='true')?'yes':(($_POST['ignoresdpversion']=='false')?'no':'')); // false
        if(isset($_POST['sdpsession'])) self::setSectionValue($data, 'general', ';sdpsession', $_POST['sdpsession']); // 'Asterisk PBX'
        if(isset($_POST['sdpowner'])) self::setSectionValue($data, 'general', ';sdpowner', $_POST['sdpowner']); // 'root'
        if(isset($_POST['encryption'])) self::setSectionValue($data, 'general', ';encryption', ($_POST['encryption']=='true')?'yes':(($_POST['encryption']=='false')?'no':'')); // false
        if(isset($_POST['encryption_taglen'])) self::setSectionValue($data, 'general', ';encryption_taglen', $_POST['encryption_taglen']); // '80'
        if(isset($_POST['avpf'])) self::setSectionValue($data, 'general', ';avpf', ($_POST['avpf']=='true')?'yes':(($_POST['avpf']=='false')?'no':'')); // true
        if(isset($_POST['force_avp'])) self::setSectionValue($data, 'general', ';force_avp', ($_POST['force_avp']=='true')?'yes':(($_POST['force_avp']=='false')?'no':'')); // false
        if(isset($_POST['rtcachefriends'])) self::setSectionValue($data, 'general', ';rtcachefriends', ($_POST['rtcachefriends']=='true')?'yes':(($_POST['rtcachefriends']=='false')?'no':'')); // false
        if(isset($_POST['rtsavesysname'])) self::setSectionValue($data, 'general', ';rtsavesysname', ($_POST['rtsavesysname']=='true')?'yes':(($_POST['rtsavesysname']=='false')?'no':'')); // false
        if(isset($_POST['rtupdate'])) self::setSectionValue($data, 'general', ';rtupdate', ($_POST['rtupdate']=='true')?'yes':(($_POST['rtupdate']=='false')?'no':'')); // true
        if(isset($_POST['rtautoclear'])) self::setSectionValue($data, 'general', ';rtautoclear', ($_POST['rtautoclear']=='true')?'yes':(($_POST['rtautoclear']=='false')?'no':'')); // true
        if(isset($_POST['ignoreregexpire'])) self::setSectionValue($data, 'general', ';ignoreregexpire', ($_POST['ignoreregexpire']=='true')?'yes':(($_POST['ignoreregexpire']=='false')?'no':'')); // false
        if(!isset($_POST['domain'])) $_POST['domain'] = array();
        self::setSectionValue($data, 'general', ';domain', $_POST['domain']); // array()
        if(isset($_POST['allowexternaldomains'])) self::setSectionValue($data, 'general', ';allowexternaldomains', ($_POST['allowexternaldomains']=='true')?'yes':(($_POST['allowexternaldomains']=='false')?'no':'')); // false
        if(isset($_POST['autodomain'])) self::setSectionValue($data, 'general', ';autodomain', ($_POST['autodomain']=='true')?'yes':(($_POST['autodomain']=='false')?'no':'')); // false
        if(isset($_POST['fromdomain'])) self::setSectionValue($data, 'general', ';fromdomain', $_POST['fromdomain']); // ''
        if(isset($_POST['snom_aoc_enabled'])) self::setSectionValue($data, 'general', ';snom_aoc_enabled', ($_POST['snom_aoc_enabled']=='true')?'yes':(($_POST['snom_aoc_enabled']=='false')?'no':'')); // false
        if(isset($_POST['jbenable'])) self::setSectionValue($data, 'general', ';jbenable', ($_POST['jbenable']=='true')?'yes':(($_POST['jbenable']=='false')?'no':'')); // false
        if(isset($_POST['jbforce'])) self::setSectionValue($data, 'general', ';jbforce', ($_POST['jbforce']=='true')?'yes':(($_POST['jbforce']=='false')?'no':'')); // false
        if(isset($_POST['jbmaxsize'])) self::setSectionValue($data, 'general', ';jbmaxsize', $_POST['jbmaxsize']); // '200'
        if(isset($_POST['jbresyncthreshold'])) self::setSectionValue($data, 'general', ';jbresyncthreshold', $_POST['jbresyncthreshold']); // '1000'
        if(isset($_POST['jbimpl'])) self::setSectionValue($data, 'general', ';jbimpl', $_POST['jbimpl']); // 'fixed'
        if(isset($_POST['jbtargetextra'])) self::setSectionValue($data, 'general', ';jbtargetextra', $_POST['jbtargetextra']); // '40'
        if(isset($_POST['jblog'])) self::setSectionValue($data, 'general', ';jblog', ($_POST['jblog']=='true')?'yes':(($_POST['jblog']=='false')?'no':'')); // false
        if(isset($_POST['auth'])) self::setSectionValue($data, 'general', ';auth', $_POST['auth']); // ''
        if(isset($_POST['transport'])) self::setSectionValue($data, 'general', ';transport', implode(',',$_POST['transport'])); // ''
        if(isset($_POST['context'])) self::setSectionValue($data, 'general', ';context', $_POST['context']);
        $result['id']='success';
        $writer->comments=$comments;
        file_put_contents('/etc/asterisk/sip.conf', $writer->writeToString($data));
        self::reloadConfig();
        } else {
          $result['id']=';deny';
        }
      } break;
      case "siptls-get": {
        $profile = array();
        $reader = new \Piwik\Ini\ExtenReader();
        $data = $reader->readFile('/etc/asterisk/sip.conf');
        $k = 'general';
        $v = $data[$k];

        $tlscertfile=self::getValue($v, ';tlscertfile', '');
        $certdata=false;
        if(($tlscertfile!='')&&file_exists($tlscertfile)) {
          if($filedata=file_get_contents($tlscertfile)) {
            $certdata=openssl_x509_parse($filedata);
          }
        }
        if($certdata) {
          if(isset($certdata['issuer']['O'])) $profile['issuer']=$certdata['issuer']['O'];
          elseif(isset($certdata['issuer']['emailAddress'])) $profile['issuer']=$certdata['issuer']['emailAddress'];
          elseif(isset($certdata['issuer']['CN'])) $profile['issuer']=$certdata['issuer']['CN'];
          else $profile['issuer']='';
          if(isset($certdata['subject']['O'])) $profile['subject']=$certdata['subject']['O'];
          elseif(isset($certdata['subject']['emailAddress'])) $profile['subject']=$certdata['subject']['emailAddress'];
          elseif(isset($certdata['subject']['CN'])) $profile['subject']=$certdata['subject']['CN'];
          else $profile['subject']='';
          if(isset($certdata['subject']['L'])) $profile['location']=$certdata['subject']['L'];
          elseif(isset($certdata['subject']['ST'])) $profile['location']=$certdata['subject']['ST'];
          else $profile['location']='';
          $profile['validfrom']=$certdata['validFrom_time_t'];
          $profile['validto']=$certdata['validTo_time_t'];
          if(isset($certdata['subject']['CN'])) $profile['cn']=$certdata['subject']['CN'];
          else $profile['cn']='';
          $profile['alias']=array();
          if(isset($certdata['extensions']['subjectAltName'])) {
            $profile['alias']=explode(',',$certdata['extensions']['subjectAltName']);
            foreach($profile['alias'] as $key => $value) {
              if(strpos($value,':')!==false) $profile['alias'][$key]=substr($value,strpos($value,':')+1);
            }
          }
        } else {
          $profile['issuer']='Сертификат не указан';
          $profile['subject']='';
          $profile['location']='';
          $profile['validfrom']='';
          $profile['validto']='';
          $profile['cn']='';
          $profile['alias']=array();
        }
        $result['tls']=$profile;
      } break;
      case "siptls-set": {
        if(checkPriv('settings_writer')) {
          $k = 'general';
          $reader = new \Piwik\Ini\ExtenReader();
          $data = $reader->readFile('/etc/asterisk/sip.conf');
          $comments = $reader->readComments('/etc/asterisk/sip.conf');
          $writer = new \Piwik\Ini\ExtenWriter();
          $result['id']=';error';
          if((isset($_FILES['privatekey'])&&isset($_FILES['certorpfx']))||(isset($_FILES['certorpfx']))) {
            $cacertdata='';
            $certdata='';
            $pkeydata='';
            if(isset($_FILES['privatekey'])) {
              $pkeydata=file_get_contents($_FILES['privatekey']['tmp_name']);
              $certdata=file_get_contents($_FILES['certorpfx']['tmp_name']);
              if(isset($_FILES['cacert'])) $cacertdata=file_get_contents($_FILES['cacert']['tmp_name']);
            } else {
              $p12data=file_get_contents($_FILES['certorpfx']['tmp_name']);
              $pass="";
              $certs = array();
              if(isset($_POST['pass'])) $pass=$_POST['pass'];
              if(openssl_pkcs12_read($p12data, $certs, $pass)) {
                $certdata=$certs['cert'];
                $pkeydata=$certs['pkey'];
                if(isset($certs['extracerts'])) {
                  foreach($certs['extracerts'] as $cert) {
                    $cacertdata.=$cert;
                  }
                }
              } else {
                if(!isset($_POST['pass'])) $result['id']=';passreq';
              }
            }
            if($certdata&&$pkeydata) {
              $cert=openssl_x509_read($certdata);
              $pkey=openssl_pkey_get_private($pkeydata);
              if(openssl_x509_check_private_key($cert, $pkey)) {
                if(openssl_x509_export_to_file($cert, '/etc/asterisk/cert.pem')&&(openssl_pkey_export_to_file($pkey, '/etc/asterisk/pkey.pem'))) {
                  self::setSectionValue($data, 'general', ';tlscertfile', '/etc/asterisk/cert.pem'); // ''
                  self::setSectionValue($data, 'general', ';tlsprivatekey', '/etc/asterisk/pkey.pem'); // ''
                  self::setSectionValue($data, 'general', ';tlscafile', ''); // ''
                  self::setSectionValue($data, 'general', ';tlscapath', '/etc/ssl/certs');
                  if($cacertdata) {
                    if(file_put_contents('/etc/asterisk/ca.pem', $cacertdata)) {
                      self::setSectionValue($data, 'general', ';tlscafile', '/etc/asterisk/ca.pem'); // ''
                    }
                  }
                  $result['id']='success';
                }
              }
            }
          } elseif(isset($_POST['certpem1'])||(isset($_FILES['cert']))) {
            if(isset($_POST['certpem1'])) {
              $certdata=$_POST['certpem1'];
            } else {
              $certdata=file_get_contents($_FILES['cert']['tmp_name']);
            }
            if($certdata) {
              $cert=openssl_x509_read($certdata);
              $pkey=file_get_contents('/etc/asterisk/pkey.pem');
              if(openssl_x509_check_private_key($cert, $pkey)) {
                if(openssl_x509_export_to_file($cert, '/etc/asterisk/cert.pem')) {
                  self::setSectionValue($data, 'general', ';tlscertfile', '/etc/asterisk/cert.pem'); // ''
                  self::setSectionValue($data, 'general', ';tlsprivatekey', '/etc/asterisk/pkey.pem'); // ''
                  self::setSectionValue($data, 'general', ';tlscafile', ''); // ''
                  self::setSectionValue($data, 'general', ';tlscapath', '/etc/ssl/certs');
                  $result['id']='success';
                }
              }
            }
          } elseif(isset($_POST['certpem2'])&&(isset($_POST['privatekeypem']))) {
            $certdata=$_POST['certpem2'];
            $pkeydata=$_POST['privatekeypem'];
            if($certdata&&$pkeydata) {
              $pkey=openssl_pkey_get_private($pkeydata);
              $cert=openssl_x509_read($certdata);
              if(openssl_x509_check_private_key($cert, $pkey)) {
                if(openssl_x509_export_to_file($cert, '/etc/asterisk/cert.pem')&&(openssl_pkey_export_to_file($pkey, '/etc/asterisk/pkey.pem'))) {
                  self::setSectionValue($data, 'general', ';tlscertfile', '/etc/asterisk/cert.pem'); // ''
                  self::setSectionValue($data, 'general', ';tlsprivatekey', '/etc/asterisk/pkey.pem'); // ''
                  self::setSectionValue($data, 'general', ';tlscafile', ''); // ''
                  self::setSectionValue($data, 'general', ';tlscapath', '/etc/ssl/certs');
                  if(isset($_POST['cacertpem'])) {
                    if(file_put_contents('/etc/asterisk/ca.pem', $cacertpem)) {
                      self::setSectionValue($data, 'general', ';tlscafile', '/etc/asterisk/ca.pem'); // ''
                    }
                  }
                  $result['id']='success';
                }
              }
            }
          }

          if($result['id']=='success') {
            $writer->comments=$comments;
            file_put_contents('/etc/asterisk/sip.conf', $writer->writeToString($data));
            self::reloadConfig();
          }
        } else {
          $result['id']=';deny';
        }
      } break;
      case "siptls-request": {
        if(checkPriv('settings_writer')) {
          $key=openssl_pkey_new(array("private_key_bits" => 4096, "private_key_type" => OPENSSL_KEYTYPE_RSA));
          $dn = array(
            "countryName" => "RU",
            "stateOrProvinceName" => "Без региона",
            "localityName" => "Автономная система",
            "organizationName" => "Организация - пользователь OAS´terisk",
            "commonName" => $_SERVER['SERVER_NAME'],
          );
          $req=openssl_csr_new($dn, $key, array('digest_alg' => 'sha256'));
          openssl_csr_export($req, $csrout);
          if(openssl_pkey_export_to_file($key, '/etc/asterisk/pkey.pem')) {
            $result['csr']=$csrout;
            $result['id']='success';
          } else {
            $result['id']=';error';
          }
        } else {
          $result['id']=';deny';
        }
      }
    }
    return $result;
  }

  public function scripts() {
    global $location;
    ?>
      <script>
      widgets.domains=class domainsWidget extends baseWidget {
        constructor(parent, data, label, hint) {
          super(parent,data,label,hint);
          this.node = document.createElement('div');
          this.node.widget = this;
          this.node.className='form-group row';
          if(this.label) {
            this.label.className = 'col-12 form-label';
            this.node.appendChild(this.label);
          }
          this.context_data=[];
          this.context_select = {theme: "bootstrap", minimumInputLength: 1, ajax: {
              transport: function(params, success, failure) {
                // fitering if params.data.q available
                var items = [];
                if (params.data && params.data.q) {
                  items = this.sender.context_data.filter(function(item) {
                      return new RegExp(params.data.q).test(item.text);
                  });
                }
                var promise = new Promise(function(resolve, reject) {
                  resolve({results: items});
                });
                promise.then(success);
                promise.catch(failure);
              },
              sender: this
            },
            allowClear: true,
            placeholder: 'По умолчанию',
            dropdownAutoWidth: true,
          };
          this.content = document.createElement('div');
          this.content.className='form-group col-12';
          this.node.appendChild(this.content);
          this.setParent(parent);
          this.inputdiv = this.createDomain('asterisk', '');
          this.inputdiv.classList.add('col-12');
          this.inputdiv.widget=this;
          this.inputdiv.btn.classList.remove('oi-minus');
          this.inputdiv.btn.classList.add('oi-plus');
          this.inputdiv.btn.onclick=this.newDomain;
          this.node.appendChild(this.inputdiv);
          this.inputdiv.contextselect.style.width='100%';
          $(this.inputdiv.contextselect).select2(this.context_select).next().css('width', '100%');
          if((typeof data != 'undefined') && data ) this.setValue(data);
        }
        inputKeypress(sender) {
          var BACKSPACE = 8;
          var DELETE = 46;
          var TAB = 9;
          var LEFT = 37 ;
          var UP = 38 ;
          var RIGHT = 39 ;
          var DOWN = 40 ;
          var END = 35 ;
          var HOME = 35 ;
          var result = false;
          // Checking backspace and delete  
          if(sender.keyCode == BACKSPACE || sender.keyCode == DELETE || sender.keyCode == TAB 
              || sender.keyCode == LEFT || sender.keyCode == UP || sender.keyCode == RIGHT || sender.keyCode == DOWN)  {
              result = true;
          }
          if(sender.target.pattern) {
            var expr=RegExp('^'+sender.target.pattern+'$','g');
            result = expr.test(sender.target.value.substr(0,sender.target.selectionStart)+sender.key+sender.target.value.substr(sender.target.selectionEnd));
          } else result = true;
          return result;
        }
        createDomain(domain, context) {
          var inputdiv = document.createElement('div');
          inputdiv.className = 'input-group';
          inputdiv.input = document.createElement('input');
          inputdiv.input.type='text';
          inputdiv.input.className='form-control col-6';
          inputdiv.input.pattern='[0-9a-z._-]+';
          inputdiv.input.value=domain;
          inputdiv.input.widget=this;
          inputdiv.input.entry=inputdiv;
          inputdiv.input.onkeypress=this.inputKeypress;
          inputdiv.appendChild(inputdiv.input);
          inputdiv.sub = document.createElement('span');
          inputdiv.sub.className='col-6 row';
          inputdiv.appendChild(inputdiv.sub);
          inputdiv.contextselect = document.createElement('select');
          inputdiv.contextselect.className='custom-select';
/*          var opt = document.createElement('option');
          opt.value='';
          opt.textContent=_('default','По умолчанию');
          inputdiv.contextselect.appendChild(opt);*/
          if(context!='') {
            var opt = document.createElement('option');
            opt.value=context;
            opt.textContent=context;
            inputdiv.contextselect.appendChild(opt);
          }
          inputdiv.contextselect.value=context;
          inputdiv.sub.appendChild(inputdiv.contextselect);
          inputdiv.subbtn = document.createElement('span');
          inputdiv.subbtn.className='input-group-append';
          inputdiv.appendChild(inputdiv.subbtn);
          inputdiv.btn = document.createElement('button');
          inputdiv.btn.className='btn btn-secondary oi oi-minus';
          inputdiv.btn.style.top='0px';
          inputdiv.btn.onclick=this.removeDomain;
          inputdiv.btn.widget=this;
          inputdiv.btn.entry=inputdiv;
          inputdiv.subbtn.appendChild(inputdiv.btn);
          return inputdiv;
        }
        getDomain(sender) {
          var domaindata = {domain: '', context: ''};
          domaindata.domain = sender.input.value;
          domaindata.context = sender.contextselect.value;
          return domaindata;
        }
        removeDomain(sender) {
          var result = true;
          sender.target.entry.parentNode.removeChild(sender.target.entry);
          return false;
        }
        newDomain(sender) {
          var result = true;
          var data = sender.target.widget.getDomain(sender.target.entry);
          for(var i=0; i<sender.target.widget.content.childNodes.length; i++) {
            if(sender.target.widget.content.childNodes[i].input.value==data.domain) return false;
          }
          var entry=sender.target.widget.createDomain(data.domain, data.context);
          entry.widget=sender.target.widget;
          entry.input.disabled=true;
          sender.target.widget.content.appendChild(entry);
          entry.contextselect.style.width='100%';
          $(entry.contextselect).select2(sender.target.widget.context_select).next().css('width', '100%');
          return result;
        }
        setValue(avalue) {
          if(typeof avalue == 'string') {
            avalue = {value: [avalue]};
          } else if((typeof avalue == 'object') && (avalue instanceof Array)) {
            avalue = {value: avalue};
          }
          if((typeof avalue.id == 'undefined')&&(this.content.id == '')) avalue.id='domains-'+Math.random().toString(36).replace(/[^a-z]+/g, '').substr(2);
          if(typeof avalue.id != 'undefined') {
            this.content.id=avalue.id;
            if(this.label) this.label.htmlFor=this.content.id;
          }
          if(typeof avalue.context_data != 'undefined') {
            this.context_data = avalue.context_data;
          }
          if(typeof avalue.value != 'undefined') {
            this.content.textContent='';
            for(var i=0; i<avalue.value.length; i++) {
              if(typeof avalue.value[i] == 'string') {
                var list=avalue.value[i].split(',');
                if(typeof list[1] != 'undefined') {
                  avalue.value[i]={domain: list[0], context: list[1]};
                } else {
                  avalue.value[i]={domain: list[0], context: ''};
                }
              }
              var entry=this.createDomain(avalue.value[i].domain, avalue.value[i].context);
              entry.input.disabled=true;
              entry.widget=this;
              this.content.appendChild(entry);
              entry.contextselect.style.width='100%';
              $(entry.contextselect).select2(this.context_select).next().css('width', '100%');
            }
          }
          return true;
        }
        disable() {
          var nodes = this.node.querySelectorAll('input');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=true;
          }
          nodes = this.node.querySelectorAll('select');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=true;
          }
          nodes = this.node.querySelectorAll('button');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=true;
          }
          return true;
        }
        disabled() {
          return this.inputdiv.btn.disabled;
        }
        enable() {
          var nodes = this.node.querySelectorAll('input');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=false;
          }
          nodes = this.node.querySelectorAll('select');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=false;
          }
          nodes = this.node.querySelectorAll('button');
          for(var i=0; i<nodes.length; i++) {
            nodes[i].disabled=false;
          }
          return true;
        }
        getID() {
          return this.content.id;
        }
        getValue() {
          var result=[];
          for(var i=0; i<this.content.childNodes.length; i++) {
            var entry=this.getDomain(this.content.childNodes[i])
            if(entry.context!='') {
              result.push(entry.domain+','+entry.context);
            } else {
              result.push(entry.domain);
            }
          }
          return result;
        }
      }

      var sip_driver=null;
      var sip_codecs=[];

      function updateSIPDriver() {
        $.getJSON('/<?=$location?>',{json: 'sipdriver-get'}).done(function(data) {
          sip_codecs=data.codecs;
          card.setValue({codecs: {value: data.codecs, clean:true}, transport: {value: data.transport, clean:true}});
          sip_driver=data.driver;
          var codecs = [];
          for(var i=0; i<sip_driver.disallow.length; i++) {
            if(sip_driver.disallow[i]=='all') {
              codecs=[];
            }
          }
          for(var i=0; i<sip_driver.allow.length; i++) {
            if(sip_driver.allow[i]=='all') {
              codecs=[];
              for(var j=0; j<sip_codecs.length; j++) {
                codecs.push(sip_codecs[j].id);
              }
            } else {
              j=findById(sip_codecs,sip_driver.allow[i]);
              if(j!=-1) codecs.push(sip_driver.allow[i]);
            }
          }
          for(param in sip_driver) {
            if((typeof sip_driver[param]=='object')&&(sip_driver[param] instanceof Array)) sip_driver[param]={value: sip_driver[param], clean: true};
          }
          sip_driver.codecs=codecs;
          sip_driver.transport.clean=false;
          card.setValue(sip_driver);
        });
      }

      function updateSIPTLS() {
        $.getJSON('/<?=$location?>',{json: 'siptls-get'}).done(function(data) {
          if(data.tls.issuer=='') data.tls.issuer=_('noissuer','Издатель не определен');
          if(data.tls.subject=='') data.tls.sublect=_('nosubject','Субъект не определен');
          if(data.tls.validfrom!='') data.tls.validfrom=new moment(data.tls.validfrom*1000).format('DD.MM.YYYY');
          if(data.tls.validto!='') data.tls.validto=new moment(data.tls.validto*1000).format('DD.MM.YYYY');
          data.tls.alias={value: data.tls.alias, clean: true};
          tlsdialog.setValue({info: data.tls});
        });
      }

      function sendSIPTLS(sender, pass) {
        var data = sender.getValue();
        var formdata = new FormData();
        for(tab in data) {
          for(entry in data[tab] ) {
            if(data[tab][entry]) formdata.append(entry, data[tab][entry]);
          }
        }
        if(typeof pass != 'undefined') {
          formdata.append('pass', pass);
        }
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=siptls-set', dataType: 'json', data: formdata, processData: false, contentType: false}).done(function(data) {
          if(data.id[0]==';') {
            switch(data.id) {
              case ";error": showalert('danger','Невозможно сохранить параметры TLS'); break;
              case ";passreq": passdialog.show();
            }
          } else {
            showalert('success','Параметры TLS успешно сохранены');
            updateSIPTLS();
          }
        });
        return true;
      }

      function sendSIPTLSRequestPass(sender) {
        sendSIPTLS(tlsdialog, sender.getValue().pass);
        return true;
      }

      function sendSIPTLSRequest(sender) {
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=siptls-request', dataType: 'json'}).done(function(data) {
          if(data.id[0]==';') {
            switch(data.id) {
              case ";error": showalert('danger','Невозможно запросить новый сертификат TLS'); break;
            }
          } else {
            var blob = new Blob([data.csr], {type: "application/x-pem-file"});
            saveAs(blob, "siptls.req");
          }
        });
        return true;
      }

      function sendSIPDriverData(sender) {
        var data = card.getValue();
        data.disallow=['all'];
        data.allow=data.codecs;
        delete data.codecs;
        $.ajax({ type: 'POST', url: '/<?=$location?>?json=sipdriver-set', dataType: 'json', data: data}).done(function(data) {
          if(data.id[0]==';') {
            switch(data.id) {
              case ";error": showalert('danger','Невозможно сохранить параметры канального драйвера'); break;
            }
          } else {
            showalert('success','Параметры канального драйвера успешно сохранены');
            updateSIPDriver();
          }
        });
      }
 
      function sendSIPDriver() {
        var proceed = false;
        showdialog('Сохранение параметров канального дравера','Вы уверены, что хотите сохранить параметры канального драйвера?',"warning",['Yes','No'],function(e) {
          if(e=='Yes') {
            proceed=true;
          }
          if(proceed) {
            sendSIPDriverData();
          }
        });
      }

      function sbapply() {
        sendSIPDriver();
      }
      var card = null;
      var tlsdialog = null;

      $(function () {
        var obj=null;
        var section = null;
        var tabs = null;
        var tab = null;

        passdialog = new widgets.dialog(rootcontent, null, _("pfx_pass","Запрос пароля сертификата"));
        passdialog.onSave=sendSIPTLSRequestPass;
        passdialog.closebtn.setLabel(_('cancel','Отмена'));
        passdialog.savebtn.setLabel(_('apply','Принять'));
        obj = new widgets.input(passdialog, {id: 'pass', password: true}, _("pass","Пароль"));
        passdialog.simplify();

        tlsdialog = new widgets.dialog(rootcontent, null, _("tls_parameters","Параметры TLS"));
        tlsdialog.onSave=sendSIPTLS;
        tabs = new widgets.tabs(tlsdialog, null);
        tab = new widgets.tab(tabs, 'info', _("info","Информация"));
        obj = new widgets.input(tab, {id: 'issuer'}, _("cert_issuer","Издатель"));
        obj = new widgets.input(tab, {id: 'subject'}, _("cert_subject","Субъект"));
        obj = new widgets.input(tab, {id: 'location'}, _("cert_location","Адрес"));

        var fromobj = new widgets.input(tab, {id: 'validfrom'}, _("rtp_port_from","Срок действия с"));
        fromobj.inputdiv.classList.remove('col-md-7');
        fromobj.inputdiv.classList.add('col-md-3');
        obj = new widgets.input(tab, {id: 'validto'}, _("rtp_port_to","по"));
        obj.label.classList.add('col-md-1');
        obj.label.classList.add('pl-md-0');
        obj.label.classList.add('pr-md-0');
        obj.label.style['text-align']='center';
        obj.inputdiv.classList.remove('col-md-7');
        obj.inputdiv.classList.add('col-md-3');
        obj.node.className='';
        fromobj.node.appendChild(obj.label);
        fromobj.node.appendChild(obj.inputdiv);

        obj = new widgets.input(tab, {id: 'cn'}, _("cert_cn","Каноническое имя"));
        obj = new widgets.list(tab, {id: 'alias'}, _("cert_alias","Синонимы"));
        tab.disable();

        tab = new widgets.tab(tabs, 'import', _("import","Импорт"));
        obj = new widgets.file(tab, {id: 'privatekey', accept: 'application/pkcs8'}, _("cert_priv","Закрытый ключ"));
        obj = new widgets.file(tab, {id: 'cacert', accept: 'application/x-x509-ca-cert,application/x-pem-file'}, _("cert_ca","Сертификат УЦ"));
        obj = new widgets.file(tab, {id: 'certorpfx', accept: 'application/x-x509-user-cert,application/x-pkcs12,application/x-pem-file'}, _("cert_orpfx","Сертификат/PFX"));

        tab = new widgets.tab(tabs, 'request', _("request","Запрос"));
        obj = new widgets.section(tab, null);
        obj.node.classList.add('text-center');
        obj = new widgets.button(obj, null, _("cert_request","Сгенерировать запрос"));
        obj.onClick=sendSIPTLSRequest;
        obj = new widgets.file(tab, {id: 'cert', accept: 'application/x-x509-user-cert,application/x-pem-file'}, _("cert","Сертификат"));
        obj = new widgets.text(tab, {id: 'certpem1', rows: 5}, _("cert_pem","Сертификат в формате PEM"));

        tab = new widgets.tab(tabs, 'pem', _("pem","Формат PEM"));
        obj = new widgets.text(tab, {id: 'privatekeypem', rows: 3}, _("cert_priv","Закрытый ключ"));
        obj = new widgets.text(tab, {id: 'cacertpem', rows: 3}, _("cert_ca","Сертификат УЦ"));
        obj = new widgets.text(tab, {id: 'certpem2', rows: 3}, _("cert","Сертификат"));

        card = new widgets.section(rootcontent,null);
        var cols = new widgets.section(card,null);
        cols.node.classList.add('row');
        var subcard1 = new widgets.columns(cols,2)
        subcard1 = new widgets.section(subcard1,null,_("generic_settings", "Основные параметры"));
        var subcard2 = new widgets.columns(cols,2);
        subcard3 = new widgets.section(subcard2,null,_("security_settings", "Параметры безопасности"));
        subcard2 = new widgets.section(subcard2,null,_("network_settings", "Сетевые параметры"));

        obj = new widgets.select(subcard1, {id: 'context', value: context_data, clean: true, search: true}, "Контекст по умолчанию", "Наименование контекста, в который попадает обработка всех входящих вызовов.<br>В указанном контексте должен быть определен набираемый абонентом номер или шаблон такого номера.");
        obj = new widgets.list(subcard1, {id: 'codecs', value: [], clean: true, checkbox: true, sorted: true}, "Поддерживыемые кодеки", "Устанавливает перечень и порядок согласования кодеков.<br>Для изменения порядка согласования кодеков используется перетаскивание.<br>Порядок не может быть изменен для унаследованных кодеков.");
        obj = new widgets.checkbox(subcard1, {single: true, id: 'faxdetect', value: false}, "Включить поддержку факса");
        obj = new widgets.checkbox(subcard1, {single: true, id: 'videosupport', value: false}, "Включить поддержку видео");
        obj = new widgets.checkbox(subcard1, {single: true, id: 'accept_outofcall_message', value: false}, "Включить текстовые сообщения");
        obj = new widgets.select(subcard1, {id: 'outofcall_message_context', value: context_data, clean: true, search: true}, "Контекст сообщений", "Наименование контекста, в который попадает обработка всех текстовых сообщений.<br>В указанном контексте должен быть определен номер назначения текстового сообщения или шаблон такого номера.");

        obj = new widgets.input(subcard2,{id: 'bindaddr', value: '0.0.0.0', placeholder: '0.0.0.0', pattern: '([0-9]{1,3}\\.){0,3}[0-9]{0,3}'},_("bindaddr","Общий интерфейс"));
        obj = new widgets.input(subcard2,{id: 'udpbindaddr', value: '0.0.0.0', placeholder: '0.0.0.0[:5060]', pattern: '([0-9]{1,3}\\.){0,3}[0-9]{0,3}(|:[0-9]{0,5})'},_("udp_bindaddr","Интерфейс для UDP"));
        obj = new widgets.checkbox(subcard2, {single: true, id: 'tcpenable', value: false}, "Включить поддержку TCP");
        obj = new widgets.input(subcard2,{id: 'tcpbindaddr', value: '0.0.0.0', placeholder: '0.0.0.0[:5060]', pattern: '([0-9]{1,3}\\.){0,3}[0-9]{0,3}(|:[0-9]{0,5})'},_("tcp_bindaddr","Интерфейс для TCP"));
        obj = new widgets.checkbox(subcard2, {single: true, id: 'tlsenable', value: false}, "Включить поддержку TLS");
        obj = new widgets.input(subcard2,{id: 'tlsbindaddr', value: '0.0.0.0', placeholder: '0.0.0.0[:5061]', pattern: '([0-9]{1,3}\\.){0,3}[0-9]{0,3}(|:[0-9]{0,5})'},_("tls_bindaddr","Интерфейс для TLS"));
        obj = new widgets.select(subcard2, {id: 'tlsclientmethod', value: [{id: 'tlsv1', text: 'TLSv1.1'}, {id: 'sslv2', text: 'SSLv2'}, {id: 'sslv3', text: 'SSLv3'}]},_("tlc_clientmethod","Метод соединения TLS"),"В целях безопасности рекомендуется выбирать TLSv1.1, так как в протоколах SSLv2/SSLv3 обнаружены критические уязвимости. В целях обратной совместимости в доверенной среде может быть указан менее стойкий алгоритм, например, для связи с АТС/шлюзом <i><b>Avaya</i></b>.");
        section = new widgets.section(subcard2,null);
        section.node.classList.add('form-group');
        section.node.classList.add('text-center');
        obj = new widgets.button(section,{class: 'secondary'},_("tls_settings","Параметры TLS..."));
        obj.onClick = function(sender) {
          tlsdialog.show();
        }

        obj = new widgets.list(subcard2,{id: 'transport', checkbox: true, sorted: true, value: []},_("transport","Поддерживыемые протоколы"));
        obj = new widgets.input(subcard2,{id: 'extipsip', value: '0.0.0.0', pattern: '([0-9]{1,3}\\.){0,3}[0-9]{0,3}(|:[0-9]{0,5})'},_("external_sip_ip","Внешний IP (SIP)"));

        obj = new widgets.iplist(subcard2, {id: 'localnet'}, _("local_net","Локальные адреса"), _("local_net_hint","Укажите адреса, подключение с которых считается локальным. Адреса вне этого списка считаются работающими во внешней сети или за NAT."));
        obj = new widgets.select(subcard2, {id: 'nat', value: [{id: '', text: 'Не задана', checked: true},{id: 'no', text: 'Отключена' },{id: 'auto_force_rport', text: 'Порт источника SIP (авто)'},{id: 'auto_comedia', text: 'Порт источника RTP (авто)'},{id: 'auto_force_rport,auto_comedia', text: 'Порт источника SIP потом RTP (авто)'},{id: 'force_rport', text: 'Порт источника SIP'},{id: 'comedia', text: 'Порт источника RTP'},{id: 'force_rport,comedia', text: 'Порт источника SIP потом RTP'}]}, _("nat","Трансляция адресов"), _("nat_forclients_hint","Управляет адресом и портом назначения RTP трафика и информации в SDP во время согласования мультимедийного потока.<br><b>«Не задана»</b> — наследуется от родительского шаблона или из параметров протокола SIP.<br><b>«Отключена»</b> — в SDP всегда передается локальный адрес, а RTP передается по адресу и номеру порта, указываемом в SDP при согласовании мультимедийного потока.<br><b>«Порт источника SIP»</b> — в качестве адреса и порта назначения RTP трафика используется адрес и порт, с которого принят пакет согласования мультимедийного потока.<br><b>«Порт источника RTP»</b> — в качестве адреса и порта назначения RTP трафика используется адрес и порт, с которого принимается входящий RTP трафик по согласованному мультимедийному потоку.<br><b>«Порт источника SIP потом RTP»</b> — в качестве адреса и порта назначения RTP трафика используется адрес и порт, с которого принят пакет согласования мультимедийного потока. После приема входящего RTP трафика по согласованному мультимедийному потоку порт меняется на номер порта, с которого был передан входящий RTP.<br><b><i>Примечение:</i></b> Режимы <i>«авто»</i> включаются, если IP адрес, с которого получен SDP не принадлежит локальному диапазону адресов, при этом в исходящем SDP указывается внешний публичный адрес."));
        obj = new widgets.select(subcard2, {id: 'directmedia', value: [{id: 'no', text: 'Запретить'}, {id: 'yes', text: 'Разрешить'}, {id: 'nonat', text: 'Запретить за NAT'}, {id: 'outgoing', text: 'После соединения'}, {id: 'update', text: 'Метод UPDATE'}, {id: 'update,nonat', text: 'Метод UPDATE за NAT'}]},_("directmedia","Использование P2P RTP"),"Устанавливает режим прямого перенаправления RTP трафика между SIP абонентами.<br>Отключите, если требуется запись разговоров или СОРМ");
        obj = new widgets.checkbox(subcard2, {single: true, id: 'directrtpsetup', value: false}, "Устанавливать P2P RTP при согласовании звонка","Автоматически согласует адреса и порты абонентских терминалов при согласовании вызова без использования REINVITE или UPDATE запроса.");
        obj = new widgets.iplist(subcard2, {id: 'directmedi-adeny'}, _("directmdeia_deny","Запретить P2P RTP"), _("directmediadeny_hint","Указывается список IP адресов для запрета Peer2Peer RTP трафика.<br>Укажите 0.0.0.0/0 для запрета Peer2Peer всем абонентским терминалам."));
        obj = new widgets.iplist(subcard2, {id: 'directmediapermit'}, _("directmedia_permit","Разрешить P2P RTP"), _("directmediapermit_hint","Укажите писок IP адресов для разрешения Peer2Peer RTP трафика.<br>Правила на разрешения перекрывают собой правила на запрет Peer2Peer RTP"));

        obj = new widgets.checkbox(subcard3, {single: true, id: 'alwaysauthreject', value: false}, "Всегда отвечать неверным паролем","По умолчанию RFC SIP протокола декларирует разные ответы при входящей регистрации для отсутствующих абонентов и неверного пароля.<br>Включение данной настройки позволяет всегда отвечать ошибкой \"Неверный пароль\", если указанного абонента не существует.");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'authfailureevents', value: false}, "Регистрировать события отказ в доступе","Создает уведомление в форме <i>события</i> об отказе в доступе вида peerstatus: rejected. Может использоваться внешними механизмами аудита");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'auth_options_requests', value: false}, "Требовать аутентификации запроса OPTIONS","По умолчанию аутентификации требуют только запросы REGISTER и INVITE.");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'auth_message_requests', value: false}, "Аутентификация отправки текстовых сообщений");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'dynamic_exclude_static', value: false}, "Запретить регистрацию с фиксированных IP адресов", "Запрещает проходить регистрацию абонентских терминалов с IP адреса, для которого уже задан абонент с таким статическим IP в настройках. Позволяет запретить регистрацию со стороны провайдера или шлюза.");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'tlsdontverifyserver', value: false}, "Не проверять сертификат сервера TLS","Позволяет подключаться к другим АТС по протоколу TLS с самоподписанными и истекшими сертификатами. Допускает отличающееся имя домена и/или IP адреса узла от указанного в сертификате.");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'encryption', value: false}, "Шифровать мультимедийный поток","Включает режим принудительного шифрования мультимедийного потока sRTP. Требует поддержки абонентскими терминалами, не обеспечивает защиты при использовании протоколов TCP и UDP.");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'allowexternaldomains', value: false}, "Разрешить звонки на нелокальные домены","Разрешает принимать запросы INVITE и REFER на нелокальные домены.<br>Если отключено, то прямые звонки SIP2SIP невозможны.");
        obj = new widgets.checkbox(subcard3, {single: true, id: 'autodomain', value: false}, "Автоматически определить домен","Автоматически считает IP адрес сетевого интерфейса и FQDN хоста как имя домена.");
        obj = new widgets.domains(subcard3, {id: 'domain', context_data: context_data}, _("domains","Обслуживаемые домены"), _("domains_hint","Определяет перечень обслуживаемых доменов и контекстов, в которых производится обработка анонимных вызовов для каждого домена.<br>Если контекст не указан, используется <i>Контекст по умолчанию.</i>"));
        obj = new widgets.iplist(subcard3, {id: 'contactdeny'}, _("contact_deny","Запретить регистрацию"), _("contactdeny_hint","Указывается список IP адресов для запрета входящей регистрации абонентских терминалов.<br>Укажите 0.0.0.0/0 для запрета регистрации всем абонентским терминалам."));
        obj = new widgets.iplist(subcard3, {id: 'contactpermit'}, _("contact_permit","Разрешить регистрацию"), _("contactdeny_hint","Укажите писок IP адресов для разрешения входящей регистрации абонентских терминалов.<br>Правила на разрешения перекрывают собой правила на запрет регистрации."));

<?php
        if(!checkPriv('settings_writer')) printf('card.disable();\n');
?>
        sidebar_apply(sbapply);
        updateSIPDriver();
        updateSIPTLS();
      })
      </script>
    <?php
  }

  public function render() {
    ?>
    <?php
  }

}

?>