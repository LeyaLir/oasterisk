 <form>
  <div class="row">
   <div class="col-sm-12 col-md-6 col-lg-8">
         <div class="form-group row">
          <label for="sip-trunk-name" class="col-5 col-form-label">Наименование контекста
          </label>
          <div class="col-7">
           <input class="form-control" type="text" value="Public" id="sip-ext-ip">
          </div>
         </div>
   </div>
   <div class="col-sm-12 col-md-6 col-lg-4">
    <div class="form-group row">
     <label for="sip-local-ip" class="col-12 col-form-label">Используемые кодеки</label>
     <div class="input-group col-12">
      <ul class="list-group col-12" id='sip-proto-list'>
       <li class="list-group-item active" draggable=true>
        <label class="custom-control custom-checkbox col-12">
         <input type="checkbox" class="custom-control-input" value='udp'>
         <span class="custom-control-indicator"></span>
         <span class="custom-control-description">Opus</span>
        </label>
       </li>
       <li class="list-group-item" draggable=true>
        <label class="custom-control custom-checkbox col-12">
         <input type="checkbox" class="custom-control-input" value='tls'>
         <span class="custom-control-indicator"></span>
         <span class="custom-control-description">GSM</span>
        </label>
       </li>
       <li class="list-group-item" draggable=true>
        <label class="custom-control custom-checkbox col-12">
         <input type="checkbox" class="custom-control-input" value='tcp'>
         <span class="custom-control-indicator"></span>
         <span class="custom-control-description">ulaw</span>
        </label>
       </li>
      </ul>
     </div>
    </div>
   </div>
  </div>
 </form>
<script>
$(function () {
  $('[data-toggle="tooltip"]').tooltip();
  $('[data-toggle="popover"]').popover();

  inputList('#sip-proto-list');
})
</script>