<?php

namespace core;

abstract class LicenseModule extends Module {

  public function getLicenseInfo($module_name) {
    $serial = $this->getRootSerial();
    $info = null;
    if(file_exists(dirname(__DIR__).'/licensing/'.$module_name.'.crt')) {
      $crt = openssl_x509_read(file_get_contents(dirname(__DIR__).'/licensing/'.$module_name.'.crt'));
      $data = openssl_x509_parse($crt);
      $info['org']=$data['subject']['O'];
      $info['serial']=$data['subject']['serialNumber'];
      $info['from']=new \DateTime('@'.$data['validFrom_time_t']);
      $info['to']=new \DateTime('@'.$data['validTo_time_t']);
    }
    return $info;
  }

  public function createRequest($module_name) {
    $dn = array(
      "countryName" => "RU",
      "name" => $module_name,
      "serialNumber" => implode(',', $this->getRootSerial())
    );

    $privkey = openssl_pkey_new();
    $csr = openssl_csr_new($dn, $privkey);

    openssl_csr_export($csr, $csrout);
    return $csrout;
  }

  abstract public function info();

}

?>