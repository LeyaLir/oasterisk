     <ul class="nav nav-tabs" role="tablist">
      <li class="nav-item">
       <a class="nav-link active" data-toggle="tab" href="#trunk-sip" role="tab">SIP</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#trunk-h323" role="tab">H323</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#trunk-fxo" role="tab">FXO</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#trunk-e1" role="tab">T1/E1</a>
      </li>
      <li class="nav-item">
       <a class="nav-link" data-toggle="tab" href="#trunk-gsm" role="tab">GSM</a>
      </li>
     </ul>
     <div class="tab-content">
      <div class="tab-pane active" id="trunk-sip" role="tabpanel">
       <div class="row">
        <div class="col-sm-12 col-md-6 col-lg-8">
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Тип канала</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-trunk-type">
            <option value="peer">Провайдер</option>
            <option value="friend">Шлюз</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Наименование канала
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="trunk name" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Сервер подключения
          </label>
          <div class="col-7">
           <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="0.0.0.0" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Логин
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="login" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Пароль
          </label>
          <div class="col-7">
           <input class="form-control" type="password" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Звонки от
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Идентификатор абонента
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Контекст канала</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="public">Public</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Тип согласования DTMF</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="auto">Автоматически</option>
            <option value="rfc" selected>Стандарт RFC</option>
            <option value="inband">Тоновый сигнал</option>
            <option value="invite">SIP Invite</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Безопасность вызовов</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="no">Обязательная аутентификация</option>
            <option value="port">Порту и пользователю</option>
            <option value="invite" selected>Согласно IP адресу</option>
            <option value="very">Согласно адресу и порту</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-12 col-form-label">Поддерживаемые кодеки</label>
          <div class="input-group col-12">
           <ul class="list-group col-12" id='sip-trunk-codecs'>
            <li class="list-group-item" draggable=true>
             <label class="custom-control custom-checkbox col-12">
              <input type="checkbox" class="custom-control-input" value='speex'>
              <span class="custom-control-indicator"></span>
              <span class="custom-control-description">Speex</span>
             </label>
            </li>
            <li class="list-group-item" draggable=true>
             <label class="custom-control custom-checkbox col-12">
              <input type="checkbox" class="custom-control-input" value='opus'>
              <span class="custom-control-indicator"></span>
              <span class="custom-control-description">Opus</span>
             </label>
            </li>
            <li class="list-group-item" draggable=true>
             <label class="custom-control custom-checkbox col-12">
              <input type="checkbox" class="custom-control-input" value='gsm'>
              <span class="custom-control-indicator"></span>
              <span class="custom-control-description">GSM</span>
             </label>
            </li>
           </ul>
          </div>
         </div>
        </div>
        <div class="col-sm-12 col-md-6 col-lg-4">
         <div class="form-group d-flex justify-content-between">
          <button type="button" class="btn btn-success col-7">Добавить</button>
          <button type="button" class="btn btn-danger col-4">Удалить</button>
         </div>
         <div class="list-group" id='sip-trunks'>
          <button type="button" class="list-group-item list-group-item-action active">Multifon</button>
          <button type="button" class="list-group-item list-group-item-action">SipNet</button>
         </div>
        </div>
       </div>
      </div>
      <div class="tab-pane" id="trunk-h323" role="tabpanel">
       <div class="row">
        <div class="col-sm-12 col-md-6 col-lg-8">
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Тип канала</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="h323-trunk-type">
            <option value="peer">Провайдер</option>
            <option value="friend">Шлюз</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Наименование канала
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="trunk name" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Сервер подключения
          </label>
          <div class="col-7">
           <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="0.0.0.0" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Логин
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="login" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Пароль
          </label>
          <div class="col-7">
           <input class="form-control" type="password" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Звонки от
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Идентификатор абонента
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="" id="sip-ext-ip">
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Контекст канала</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="public">Public</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-5 col-form-label">Тип согласования DTMF</label>
          <div class="input-group col-7">
           <select class="custom-select col-12" id="sip-fax-context">
            <option value="auto">Автоматически</option>
            <option value="rfc" selected>Стандарт RFC</option>
            <option value="inband">Тоновый сигнал</option>
            <option value="invite">SIP Invite</option>
           </select>
          </div>
         </div>
         <div class="form-group row">
          <label for="sip-local-ip" class="col-12 col-form-label">Поддерживаемые кодеки</label>
          <div class="input-group col-12">
           <ul class="list-group col-12" id='sip-trunk-codecs'>
            <li class="list-group-item" draggable=true>
             <label class="custom-control custom-checkbox col-12">
              <input type="checkbox" class="custom-control-input" value='speex'>
              <span class="custom-control-indicator"></span>
              <span class="custom-control-description">Speex</span>
             </label>
            </li>
            <li class="list-group-item" draggable=true>
             <label class="custom-control custom-checkbox col-12">
              <input type="checkbox" class="custom-control-input" value='opus'>
              <span class="custom-control-indicator"></span>
              <span class="custom-control-description">Opus</span>
             </label>
            </li>
            <li class="list-group-item" draggable=true>
             <label class="custom-control custom-checkbox col-12">
              <input type="checkbox" class="custom-control-input" value='gsm'>
              <span class="custom-control-indicator"></span>
              <span class="custom-control-description">GSM</span>
             </label>
            </li>
           </ul>
          </div>
         </div>
        </div>
        <div class="col-sm-12 col-md-6 col-lg-4">
         <div class="form-group d-flex justify-content-between">
          <button type="button" class="btn btn-success col-7">Добавить</button>
          <button type="button" class="btn btn-danger col-4">Удалить</button>
         </div>
         <div class="list-group" id='sip-trunks'>
          <button type="button" class="list-group-item list-group-item-action active">AllCodes P104</button>
         </div>
        </div>
       </div>
      </div>
      <div class="tab-pane" id="trunk-fxo" role="tabpanel">
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">fxo:</label>
        </div>
        <div class="col">
         <label class="col-form-label">ООО «Открытые Автоматизированные Системы» - УЦ «Исток»</label>
        </div>
       </div>
      </div>
      <div class="tab-pane" id="trunk-e1" role="tabpanel">
       <div class="row">
        <div class="col-3">
         <label class="col-form-label">e1:</label>
        </div>
        <div class="col">
         <label class="col-form-label">ООО «Открытые Автоматизированные Системы» - УЦ «Исток»</label>
        </div>
       </div>
      </div>
     </div>
<script>
$(function () {
  inputList('#sip-trunk-codecs');
})
</script>
