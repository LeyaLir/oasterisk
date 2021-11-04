<?php

namespace core;

class AppearenceREST extends \module\Rest {

  public static function getServiceLocation() {
    return 'general/appearence';
  }

  public function json(string $request, \stdClass $request_data) {
    $result = array();
    switch($request) {
      case "get":{
        $return = new \stdClass();
        $return->savesystem=(self::checkPriv('settings_writer')&&!self::checkObjects());
        $perm = self::$user->group->id;
        $return->savegroup=self::checkEffectivePriv('security_group', $perm, 'security_writer');
        $return->current = \core\AppearenceModule::getCurrentSettings();
        $return->defaults = \core\AppearenceModule::getCurrentSettings(true);
        $result = self::returnResult($return);
      } break;
      case "set":{
        $perm = self::$user->group->id;
        switch($request_data->savetype) {
          case 0: {
            $ini = self::getINI('/etc/asterisk/manager.conf');
            $login = $_SESSION['login'];
            $defaults = \core\AppearenceModule::getCurrentSettings(true);
            if(isset($ini->$login)) {
              foreach(array_keys($defaults) as $key) {
                if(isset($request_data->$key)) {
                  $ini->$login->$key = (string) $request_data->$key;
                }
              }
              if($ini->save()) {
                $result = self::returnSuccess();
              } else {
                $result = self::returnError('danger', 'Не удалось сохранить настройки стиля');
              }
            }
            $result = self::returnSuccess();
          } break;
          case 1: {
            if(self::checkEffectivePriv('security_group', $perm, 'security_writer')) {
              foreach($request_data as $key => $value) {
                self::setDB('appearence/'.$perm, $key, $value);
              }   
              $result = self::returnSuccess();
            } else {
              $result = self::returnError('danger', 'Отказано в доступе');
            }
            $result = self::returnSuccess();
          } break;
          case 2: {
            if(self::checkPriv('settings_writer')&&!self::checkObjects()) {
              $ini = self::getINI('/etc/asterisk/asterisk.conf');
              foreach($request_data as $param => $value) {
                if($param != 'savetype') {
                  $ini->appearence->$param = $value;
                }
              }          
              if($ini->save()) {
                $result = self::returnSuccess();
              } else {
                $result = self::returnError('danger', 'Не удалось сохранить настройки стиля');
              }
            } else {
              $result = self::returnError('danger', 'Отказано в доступе');
            }
          } break;
          default: {
            $result = self::returnError('danger', 'Неверно указан тип сохраняемых настроек');
          }
        }
      } break;
      case "reset":{
        switch($request_data->resettype) {
          case 0: {
            $ini = self::getINI('/etc/asterisk/manager.conf');
            $login = $_SESSION['login'];
            $defaults = \core\AppearenceModule::getCurrentSettings(true);
            if(isset($ini->$login)) {
              foreach(array_keys($defaults) as $key) {
                if(isset($ini->$login->$key)) unset($ini->$login->$key);
              }
              if($ini->save()) {
                $result = self::returnSuccess();
              } else {
                $result = self::returnError('danger', 'Не удалось сохранить настройки стиля');
              }
            }
            $result = self::returnSuccess();
          } break;
          case 1: {
            $perm = self::$user->group->id;
            if(self::checkEffectivePriv('security_group', $perm, 'security_writer')) {
              self::deltreeDB('appearence/'.$perm);   
              $result = self::returnSuccess();
            } else {
              $result = self::returnError('danger', 'Отказано в доступе');
            }
          } break;
          case 2: {
            if(self::checkPriv('settings_writer')&&!self::checkObjects()) {
              $ini = self::getINI('/etc/asterisk/asterisk.conf');
              if(isset($ini->appearence)) unset($ini->appearence);
              if($ini->save()) {
                $result = self::returnSuccess();
              } else {
                $result = self::returnError('danger', 'Не удалось сохранить настройки стиля');
              }
            } else {
              $result = self::returnError('danger', 'Отказано в доступе');
            }
          } break;
          default: {
            $result = self::returnError('danger', 'Неверно указан тип сохраняемых настроек');
          }
        }
      } break;
      case "templates":{
        $templates = array();
        $modtemplates = getModuleByClass('core\AppearenceTemplate');
        if($modtemplates) {
            foreach($modtemplates as $template) {
                $templates[] = $template->info();
            }
        }
        $result = self::returnResult($templates);
      } break;
    }
    return $result;
  }

}