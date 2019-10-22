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
         <div class="form-group d-flex justify-content-between">
          <button type="button" class="btn btn-success col-7">Добавить</button>
          <button type="button" class="btn btn-danger col-4">Удалить</button>
         </div>
         <div class="list-group" id='sip-trunks'>
          <button type="button" class="list-group-item list-group-item-action active">Public</button>
          <button type="button" class="list-group-item list-group-item-action">Default</button>
          <button type="button" class="list-group-item list-group-item-action">Messages</button>
          <button type="button" class="list-group-item list-group-item-action">Fax</button>
          <button type="button" class="list-group-item list-group-item-action">SMS</button>
         </div>
        </div>
       </div>
<script>
$(function () {
  inputList('#sip-trunk-codecs');
})
</script>
