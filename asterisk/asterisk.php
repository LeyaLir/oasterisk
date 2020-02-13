<?php

function fingerprint($filename) {
  $result = $filename;
  if($filename[0]=='/') {
    $afilename=$_SERVER['DOCUMENT_ROOT'].$filename;
  } else {
    $afilename=$_SERVER['DOCUMENT_ROOT'].'/'.$filename;
  }
  if(file_exists($afilename)) {
    $fingerprint=date('YmdHis',fileatime($afilename));
    $result = substr($filename, 0, strrpos($filename, '.')).'%23'.$fingerprint.substr($filename, strrpos($filename, '.'));
  }
  return $result;
}

function getDateDiff(&$datea, &$dateb) {
  return abs($dateb->getTimestamp()-$datea->getTimestamp());
}

?>
