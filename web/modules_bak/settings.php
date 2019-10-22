<?php
namespace settings;

class Module {

  function check($write=false) {
    return true;
  }

  function json() {

  }

  function render() {
?>
<div class="modal fade" id='tls-dialog'>
 <div class="modal-dialog modal-lg" role="document">
  <div class="modal-content">
   <div class="modal-header">
    <h5 class="modal-title">Параметры TLS</h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
     <span aria-hidden="true">&times;</span>
    </button>
   </div>
   <div class="modal-body">
    <form enctype="multipart/form-data" method="POST">
     <ul class="nav nav-tabs" role="tablist">
      <li class="nav-item">
       <a class="nav-link active" data-toggle="tab" href="#tls-info" role="tab">Информация</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#tls-import" role="tab">Импорт</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#tls-request" role="tab">Запрос</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#tls-pem" role="tab">PEM</a>
      </li>
     </ul>
     <div class="tab-content">
      <div class="tab-pane active" id="tls-info" role="tabpanel">
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">Издатель:</label>
        </div>
        <div class="col">
         <label class="col-form-label">ООО «Открытые Автоматизированные Системы» - УЦ «Исток»</label>
        </div>
       </div>
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">Субъект:</label>
        </div>
        <div class="col">
         <label class="col-form-label">ООО «Открытые Автоматизированные Системы»</label>
        </div>
       </div>
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">Город:</label>
        </div>
        <div class="col">
         <label class="col-form-label">Тюмень</label>
        </div>
       </div>
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">Срок действия с:</label>
        </div>
        <div class="col">
         <label class="col-form-label">01.01.2017</label>
        </div>
        <div class="col-1">
         <label class="col-form-label">по:</label>
        </div>
        <div class="col">
         <label class="col-form-label">31.12.2017</label>
        </div>
       </div>
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">Каноническое имя:</label>
        </div>
        <div class="col">
         <label class="col-form-label">oasterisk.site</label>
        </div>
       </div>
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">Синонимы:</label>
        </div>
        <div class="col">
         <label class="col-form-label">oasterisk.site, 127.0.0.1</label>
        </div>
       </div>
      </div>
      <div class="tab-pane" id="tls-import" role="tabpanel">
       <div class="form-group row">
        <label class="col-form-label col-3">Закрытый ключ:</label>
        <label class="custom-file col-9">
         <input type="import-priv-file" id="file" class="custom-file-input" accept="application/pkcs8">
         <span class="custom-file-control"></span>
        </label>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-3">Сертификат УЦ:</label>
        <label class="custom-file col-9">
         <input type="import-ca-file" id="file" class="custom-file-input" accept="application/x-x509-ca-cert,application/x-pem-file">
         <span class="custom-file-control"></span>
        </label>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-3">Промежуточные УЦ:</label>
        <label class="custom-file col-9">
         <input type="import-sub-file" id="file" class="custom-file-input" accept="application/x-x509-ca-cert,application/x-pem-file">
         <span class="custom-file-control"></span>
        </label>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-3">Сертификат/PFX:</label>
        <label class="custom-file col-9">
         <input type="import-crt-file" id="file" class="custom-file-input" accept="application/x-x509-user-cert,application/x-pkcs12,application/x-pem-file">
         <span class="custom-file-control"></span>
        </label>
       </div>
      </div>
      <div class="tab-pane" id="tls-request" role="tabpanel">
       <div class="form-group row">
        <label for="sip-ext-rtpip" class="col-6 col-form-label">Создание нового сертификата</label>
        <button type="button" class="btn btn-secondary col-6">Сгенерировать запрос</button>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-3">Сертификат:</label>
        <label class="custom-file col-9">
         <input type="file" id="req-crt-file" class="custom-file-input" accept="application/x-x509-user-cert,application/x-pem-file">
         <span class="custom-file-control"></span>
        </label>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-12">Сертификат в формате PEM:</label>
        <textarea class="form-control" id="req-crt-pem" rows="5"></textarea>
       </div>
      </div>
      <div class="tab-pane" id="tls-pem" role="tabpanel">
       <div class="form-group row">
        <label class="col-form-label col-12">Закрытый ключ:</label>
        <textarea class="form-control" id="pem-priv" rows="3"></textarea>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-12">Сертификат УЦ:</label>
        <textarea class="form-control" id="pem-ca" rows="3"></textarea>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-12">Промежуточные УЦ:</label>
        <textarea class="form-control" id="pem-sub" rows="3"></textarea>
       </div>
       <div class="form-group row">
        <label class="col-form-label col-12">Сертификат:</label>
        <textarea class="form-control" id="pem-crt" rows="3"></textarea>
       </div>
      </div>
     </div>
    </form>
   </div>
   <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Закрыть</button>
   </div>
  </div>
 </div>
</div>
<div class="row">
<div class="col-xs-12 com-sm-6 col-lg-4" id='SIP'>
 <div class="card">
  <div class="card-header">
   Сетевые параметры
  </div>
  <div class="card-block">
   <form>
    <div class="form-group row">
     <label for="sip-ext-ip" class="col-5 col-form-label">Внешний IP/SIP
      <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Внешний IP SIP" data-content="Укажите внешний ядрес шлюза если cервер находится за NAT и имеет внешние подключения клиентов или к провайдеру IP телефонии." data-trigger='hover' data-html=true>?</span>
     </label>
     <div class="col-7">
      <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="0.0.0.0" id="sip-ext-ip">
     </div>
    </div>
    <div class="form-group row">
     <label for="rtp-ext-ip" class="col-5 col-form-label">Внешний IP/RTP
      <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Внешний IP RTP" data-content="Укажите внешний ядрес шлюза для голосового трафика если он отличается от публичного адреса сервера." data-trigger='hover' data-html=true>?</span>
     </label>
     <div class="col-7">
      <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="0.0.0.0" id="rtp-ext-ip">
     </div>
    </div>
    <div class="form-group row">
     <label for="sip-ext-rtpip" class="col-5 col-form-label">Диапазон портов RTP с</label>
     <div class="col-3">
      <input class="form-control" type="text" value="1000" id="rtp-from">
     </div>
     <div class="col-1">
      <label class="col-form-label">по</label>
     </div>
     <div class="col-3">
      <input class="form-control" type="text" value="2000" id="rtp-to">
     </div>
    </div>
    <div class="form-group row">
     <label for="sip-local-ip" class="col-12 col-form-label">Локальные адреса
      <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Локальные адреса" data-content="Укажите адреса, определяемые как локальные (без использования NAT)" data-trigger='hover' data-html=true>?</span>
     </label>
     <div class="input-group col-12">
      <input class="form-control" type="text" readonly value="127.0.0.0/8" id="sip-ext-ip">
      <span class="input-group-btn">
        <button class="btn btn-secondary">-</button>
      </span>
     </div>
     <div class="input-group col-12">
      <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="192.168.0.0" id="sip-ext-ip">
      <select class="custom-select" id="sip-local-ip">
       <option>0</option>
       <option>8</option>
       <option>12</option>
       <option>16</option>
       <option selected>24</option>
       <option>25</option>
       <option>27</option>
       <option>29</option>
       <option>32</option>
       <option>1</option>
       <option>2</option>
       <option>3</option>
       <option>4</option>
       <option>5</option>
       <option>6</option>
       <option>7</option>
       <option>9</option>
       <option>10</option>
       <option>11</option>
       <option>13</option>
       <option>14</option>
       <option>15</option>
       <option>17</option>
       <option>18</option>
       <option>19</option>
       <option>20</option>
       <option>21</option>
       <option>22</option>
       <option>23</option>
       <option>26</option>
       <option>28</option>
       <option>30</option>
      </select>
      <span class="input-group-btn">
        <button class="btn btn-secondary">+</button>
      </span>
     </div>
    </div>
    <div class="form-group row">
     <label for="sip-local-ip" class="col-7 col-form-label">Использовать NAT для клиентов</label>
     <div class="input-group col-5">
      <select class="custom-select col-12" id="sip-nat-mode">
       <option value="no">Нет</option>
       <option value="auto">Авто</option>
       <option value="comedia">Только RTP</option>
       <option value="always">Всегда</option>
      </select>
     </div>
    </div>
    <label class="custom-control custom-checkbox">
     <input type="checkbox" class="custom-control-input" id="net-by-the-net">
     <span class="custom-control-indicator"></span>
     <span class="custom-control-description col">Включить «Сеть-За-Сетью»
     <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Сеть-За-Сетью" data-content="Создает виртуальный сетевой интерфейс с указанным внешним IP адресом.<br><br><center><img class='col-8' src='/net-by-the-net.png'></center><br>Требует наличия симметричного NAT, DMZ или статического маршрута." data-trigger='hover' data-html=true>?</span>
     </span>
    </label>
   </form>
  </div>
 </div>
</div>
<div class="col-xs-12 com-sm-6 col-lg-4" id='IAX'>
 <div class="card">
  <div class="card-header">
   Параметры SIP
  </div>
  <div class="card-block">
   <form>
    <div class="form-group row">
     <label for="sip-ext-rtpip" class="col-3 col-form-label">Порт UDP</label>
     <div class="col-3">
      <input class="form-control" type="text" value="5060" id="sip-udp">
     </div>
     <div class="col-3">
      <label class="col-form-label">Порт TCP</label>
     </div>
     <div class="col-3">
      <input class="form-control" type="text" value="5060" id="sip-tcp">
     </div>
    </div>
    <div class="form-group row">
     <label for="sip-ext-rtpip" class="col-3 col-form-label">Порт TLS</label>
     <div class="col-3">
      <input class="form-control" type="text" value="5061" id="sip-tls">
     </div>
     <div class="col-6">
      <span class="input-group-btn">
       <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#tls-dialog">Параметры TLS</button>
      </span>
     </div>
    </div>
    <div class="form-group row">
     <label for="sip-local-ip" class="col-12 col-form-label">Поддерживаемые протоколы</label>
     <div class="input-group col-12">
      <ul class="list-group col-12" id='sip-proto-list'>
       <li class="list-group-item" draggable=true>
        <label class="custom-control custom-checkbox col-12">
         <input type="checkbox" class="custom-control-input" value='udp'>
         <span class="custom-control-indicator"></span>
         <span class="custom-control-description">UDP</span>
        </label>
       </li>
       <li class="list-group-item" draggable=true>
        <label class="custom-control custom-checkbox col-12">
         <input type="checkbox" class="custom-control-input" value='tls'>
         <span class="custom-control-indicator"></span>
         <span class="custom-control-description">TLS</span>
        </label>
       </li>
       <li class="list-group-item" draggable=true>
        <label class="custom-control custom-checkbox col-12">
         <input type="checkbox" class="custom-control-input" value='tcp'>
         <span class="custom-control-indicator"></span>
         <span class="custom-control-description">TCP</span>
        </label>
       </li>
      </ul>
     </div>
    </div>
    <label class="custom-control custom-checkbox">
     <input type="checkbox" class="custom-control-input" id="sip-proto-text">
     <span class="custom-control-indicator"></span>
     <span class="custom-control-description col">Включить текстовые сообщения
     </span>
    </label>
    <div class="form-group row">
     <label for="sip-local-ip" class="col-5 col-form-label">Контекст сообщений</label>
     <div class="input-group col-7">
      <select class="custom-select col-12" id="sip-text-context">
       <option value="messages">Messages</option>
      </select>
     </div>
    </div>
    <label class="custom-control custom-checkbox">
     <input type="checkbox" class="custom-control-input" id="sip-proto-video">
     <span class="custom-control-indicator"></span>
     <span class="custom-control-description col">Включить поддержку видео
     </span>
    </label>
    <label class="custom-control custom-checkbox">
     <input type="checkbox" class="custom-control-input" id="sip-proto-fax">
     <span class="custom-control-indicator"></span>
     <span class="custom-control-description col">Включить поддержку факса
     </span>
    </label>
    <div class="form-group row">
     <label for="sip-local-ip" class="col-5 col-form-label">Контекст факса</label>
     <div class="input-group col-7">
      <select class="custom-select col-12" id="sip-fax-context">
       <option value="messages">Fax</option>
      </select>
     </div>
    </div>
   </form>
  </div>
 </div>
</div>
<div class="col-xs-12 com-sm-6 col-lg-4" id='RTP'>
 <div class="card">
  <div class="card-header">
   Веб интерфейс
  </div>
  <div class="card-block">
   <form>
    <div class="form-group row">
     <label for="sip-local-ip" class="col-12 col-form-label">Разрешенные адреса
      <span class="badge badge-pill badge-info" data-toggle="popover" data-placement="top" title="Разрешенные адреса" data-content="Укажите адреса с которых будет разрешен доступ к панели управления Колл-Центром" data-trigger='hover' data-html=true>?</span>
     </label>
     <div class="input-group col-12">
      <input class="form-control" type="text" readonly value="127.0.0.0/8" id="sip-ext-ip">
      <span class="input-group-btn">
        <button class="btn btn-secondary">-</button>
      </span>
     </div>
     <div class="input-group col-12">
      <input class="form-control" type="text" readonly value="172.16.0.0/12" id="sip-ext-ip">
      <span class="input-group-btn">
        <button class="btn btn-secondary">-</button>
      </span>
     </div>
     <div class="input-group col-12">
      <input class="form-control" type="text" readonly value="10.0.0.0/8" id="sip-ext-ip">
      <span class="input-group-btn">
        <button class="btn btn-secondary">-</button>
      </span>
     </div>
     <div class="input-group col-12">
      <input class="form-control" type="text" readonly value="192.168.0.0/16" id="sip-ext-ip">
      <span class="input-group-btn">
        <button class="btn btn-secondary">-</button>
      </span>
     </div>
     <div class="input-group col-12">
      <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="192.168.0.0" id="sip-ext-ip">
      <select class="custom-select" id="sip-local-ip">
       <option>0</option>
       <option>8</option>
       <option>12</option>
       <option>16</option>
       <option selected>24</option>
       <option>25</option>
       <option>27</option>
       <option>29</option>
       <option>32</option>
       <option>1</option>
       <option>2</option>
       <option>3</option>
       <option>4</option>
       <option>5</option>
       <option>6</option>
       <option>7</option>
       <option>9</option>
       <option>10</option>
       <option>11</option>
       <option>13</option>
       <option>14</option>
       <option>15</option>
       <option>17</option>
       <option>18</option>
       <option>19</option>
       <option>20</option>
       <option>21</option>
       <option>22</option>
       <option>23</option>
       <option>26</option>
       <option>28</option>
       <option>30</option>
      </select>
      <span class="input-group-btn">
        <button class="btn btn-secondary">+</button>
      </span>
     </div>
    </div>
    <div class="form-group row">
     <label class="col-6 col-form-label">Шифрованный доступ</label>
     <div class="col-6">
      <span class="input-group-btn">
       <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#tls-dialog">Параметры TLS</button>
      </span>
     </div>
    </div>
   </form>
  </div>
 </div>
</div>
</div>
<script>
$(function () {
  $('[data-toggle="tooltip"]').tooltip();
  $('[data-toggle="popover"]').popover();

  inputList('#sip-proto-list');
})
</script>
<?php
  }

}
?>