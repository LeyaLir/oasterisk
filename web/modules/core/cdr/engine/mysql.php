<?php

namespace core;

class MysqlCdrEngine extends CdrEngine {

  public function info() {
    return array("name" => 'mysql', "title" => 'База данных MySQL');
  }

  public static function check($write = false) {
    $result = true;
    $result &= self::checkModule('cdr', 'mysql', true);
    $result &= self::checkPriv('cdr');
    $result &= self::checkLicense('oasterisk-core');
    return $result;
  }

  public static function getValue(&$array, $key, $default) {
    if(isset($array[$key])) return $array[$key];
    return $default;
  }

  /***
  Return rowset with structure:
   {id - row id
    uid, lid - unique and linked id
    from - call date
    answer - answer date
    to - call end date
    duration - total call time
    seconds - answered time
    src - {
           channel - source channel in <TECH>/<peer>
           user - source peer
           num - source phone number
           name - source callerid name
          }
    dst - {
           channel - destination channel in <TECH>/<peer>
           user - empty value
           num - destination phone number
           name - destination callerid name
          }
     entry - {
              exten - Extension
              context - Context
              app - Application name
              data - Application data
             }
     state - Call status
     record - Record file
     action - Extra realtime operator action
    }
  */
  public function cdr(\DateTime $from, \DateTime $to) {
    $result = array();
    $reader = new \ExtenReader();
    $data = $reader->readFile('/etc/asterisk/cdr_mysql.conf');

    $hostname = self::getValue($data['global'], ';hostname', '127.0.0.1');
    $table = self::getValue($data['global'], ';table', 'cdr');
    $dbname = self::getValue($data['global'], ';dbname', 'cdrdb');
    $password = self::getValue($data['global'], ';password', 'asterisk');
    $user = self::getValue($data['global'], ';user', 'asterisk');
    $port = (int)self::getValue($data['global'], ';port', 3306);
    $sock = self::getValue($data['global'], ';sock', '');

    $sql = new \mysqli($hostname, $user, $password, $dbname, $port, $sock);
    if($sql) {
      $sql->query('SET names \'utf8\'');
      $stmt = $sql->prepare('select * from cdr where start between ? and ? order by uniqueid asc, start asc');
      $fromstr=$from->format('Y-m-d\TH:i:s');
      $tostr=$to->format('Y-m-d\TH:i:s');
      $stmt->bind_param('ss', $fromstr, $tostr);
      $stmt->execute();
      $stmt->store_result();
      $row=array();
      $bindVarsArray=array();
      $meta = $stmt->result_metadata();
      while ($column = $meta->fetch_field()) {
        $bindVarsArray[] = &$row[$column->name];
      }
      call_user_func_array(array($stmt, 'bind_result'), $bindVarsArray);

      while($stmt->fetch()) {
        $rowdata = array();
        $rowdata['id']=$row['sequence'];
        $rowdata['uid']=$row['uniqueid'];
        $rowdata['lid']=isset($row['linkedid'])?$row['linkedid']:null;
        $rowdata['from']=new \DateTime($row['start'],new \DateTimeZone('UTC'));
        $rowdata['answer']=null;
        $rowdata['to']=null;
        $rowdata['seconds']=isset($row['billsec'])?$row['billsec']:null;
        $rowdata['duration']=isset($row['duration'])?$row['duration']:null;
        if(($rowdata['to']===null)&&($rowdata['duration']!==null)) $rowdata['to']=(clone $rowdata['from'])->add(new \DateInterval('PT'.$rowdata['duration'].'S'));
        if(($rowdata['answer']===null)&&($rowdata['to']!==null)&&($rowdata['seconds']!==null)) $rowdata['answer']=(clone $rowdata['to'])->sub(new \DateInterval('PT'.$rowdata['seconds'].'S'));
        if(($rowdata['duration']===null)&&($rowdata['to']!==null)) $rowdata['duration']=getDateDiff($rowdata['from'], $rowdata['to']);
        if(($rowdata['seconds']===null)&&($rowdata['answer']!==null)&&($rowdata['to']!==null)) $rowdata['seconds']=getDateDiff($rowdata['answer'], $rowdata['to']);
        $rowdata['src']['channel']=$row['channel'];
        $rowdata['src']['user']=$row['src']?$row['src']:'';
        $rowdata['src']['num']='';
        $rowdata['src']['name']='';
        if(isset($row['clid']))
          if(preg_match('/("(.+)"|([^ <>]+)|)\s*(<([a-z0-9.@_-]{0,})(>|)|)/',$row['clid'],$match)) {
            if(empty($match[2])) $rowdata['src']['name']=mb_check_encoding($match[1])?$match[1]:'';
              else $rowdata['src']['name']=mb_check_encoding($match[2])?$match[2]:'';
            $rowdata['src']['num']=$match[5];
            if(($rowdata['src']['name']=='""')||($rowdata['src']['num']==$rowdata['src']['name'])) $rowdata['src']['name']='';
          };
        $rowdata['dst']['channel']=$row['dstchannel']?$row['dstchannel']:'';
        $rowdata['dst']['user']='';
        $rowdata['dst']['num']='';
        $rowdata['dst']['name']='';
        if(isset($row['dstclid']))
          if(preg_match('/("(.+)"|([^ <>]+)|)\s*(<([a-z0-9.@_-]{0,})(>|)|)/',$row['dstclid'],$match)) {
            if(empty($match[2])) $rowdata['dst']['name']=mb_check_encoding($match[1])?$match[1]:'';
              else $rowdata['dst']['name']=mb_check_encoding($match[2])?$match[2]:'';
            $rowdata['dst']['num']=$match[5];
            if(($rowdata['dst']['name']=='""')||($rowdata['dst']['num']==$rowdata['dst']['name'])) $rowdata['dst']['name']='';
          };
        $rowdata['entry']['exten']=isset($row['dst'])?$row['dst']:null;
        $rowdata['entry']['context']=isset($row['dcontext'])?$row['dcontext']:null;
        $rowdata['entry']['app']=$row['lastapp'];
        $rowdata['entry']['data']=$row['lastdata'];
        $rowdata['state']=strtolower($row['disposition']);
        $rowdata['record']=isset($row['recordingfile'])?(empty($row['recordingfile'])?'':'/recording/'.rawurlencode(str_replace('/var/spool/asterisk/monitor/','',$row['recordingfile']))):'';
        $rowdata['action']=isset($row['action'])?trim($row['action']," \t\n\r\0\x0B\"\'"):'';
        if(empty($rowdata['dst']['num'])) $rowdata['dst']['num']=$rowdata['entry']['exten'];
        $result[] = $rowdata;
      }
      $stmt->close();
      $sql->close();
    }
    return $result;
  }

}

?>
