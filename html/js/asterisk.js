function getTime(date) {
  var hours = date.getHours();
  var minutes = "0" + date.getMinutes();
  var seconds = "0" + date.getSeconds();
  return hours + ':' + minutes.substr(-2) + ':' + seconds.substr(-2);
}

function getDateTime(date) {
  var day = "0" + date.getDate();
  var month = "0" + (date.getMonth()+1);
  var year = date.getYear()+1900;
  var hours = "0" + date.getHours();
  var minutes = "0" + date.getMinutes();
  var seconds = "0" + date.getSeconds();
  return  day.substr(-2) + '.' + month.substr(-2) + '.' + year + ' ' + hours.substr(-2) + ':' + minutes.substr(-2) + ':' + seconds.substr(-2);
}

function getUTCTime(date) {
  var hours = date.getUTCHours();
  var minutes = "0" + date.getUTCMinutes();
  var seconds = "0" + date.getUTCSeconds();
  return hours + ':' + minutes.substr(-2) + ':' + seconds.substr(-2);
}

function UTC(millis) {
  var d = new Date(millis);
  return d;
}


function addAccessEntry(select, ip, prefix) {
    var list = readAccessList(select.parent());
    if(list.indexOf(ip+'/'+prefix)==-1) {
      $('<div class="input-group col-12" id="entry">\
            <input class="form-control" type="text" readonly value="'+ip+'/'+prefix+'">\
            <span class="input-group-btn">\
              <button class="btn btn-secondary" style="min-width: 2.4rem;">-</button>\
            </span>\
           </div>').insertBefore(select).find('button').click(function(ev) {$(ev.target).parent().parent().remove()});
    }
}

function accessList(sender, list) {

  var select = $('<div class="input-group col-12">\
            <input class="form-control" type="text" pattern="[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}" value="192.168.0.0">\
            <select class="custom-select">\
             <option>0</option>\
             <option>8</option>\
             <option>12</option>\
             <option>16</option>\
             <option selected>24</option>\
             <option>25</option>\
             <option>27</option>\
             <option>29</option>\
             <option>32</option>\
             <option>1</option>\
             <option>2</option>\
             <option>3</option>\
             <option>4</option>\
             <option>5</option>\
             <option>6</option>\
             <option>7</option>\
             <option>9</option>\
             <option>10</option>\
             <option>11</option>\
             <option>13</option>\
             <option>14</option>\
             <option>15</option>\
             <option>17</option>\
             <option>18</option>\
             <option>19</option>\
             <option>20</option>\
             <option>21</option>\
             <option>22</option>\
             <option>23</option>\
             <option>26</option>\
             <option>28</option>\
             <option>30</option>\
             <option>32</option>\
            </select>\
            <span class="input-group-btn">\
              <button class="btn btn-secondary" style="min-width: 2.4rem;">+</button>\
            </span>\
           </div>').appendTo($(sender));
           select.find('button').click(function(ev) { addAccessEntry(select, select.find('input').val(), select.find('select').val()) });
        setAccessList(sender, list);
}

function setAccessList(sender, list) {
  $(sender).find('#entry').remove();
  var select=$(sender).find('select').parent();
  if(list!=null) {
    for(var i=0; i<list.length; i++) {
      var entry=list[i].split('/');
      addAccessEntry(select, entry[0],entry[1]);
    }
  }
}

function readAccessList(sender) {
  var result = [];
  $(sender).find('#entry input').each(function(i, input) {
    result.push(input.value);
  });
  return result;
}

function inputList(sender) {

  function inputClick(ev) {
    var dragDstEl = ev.target;
    while($(dragDstEl).parent()[0].tagName!='UL')
      dragDstEl = $(dragDstEl).parent()[0];
    var dragSrcEl = dragDstEl;

    if(ev.target.checked) {
      do {
        if($(dragDstEl).prev().length>0) {
          dragDstEl = $(dragDstEl).prev()[0];
        } else {
          $(dragDstEl).before(dragSrcEl);
          return true;
        }
      } while(!$(dragDstEl).find('input').prop('checked'));
      $(dragDstEl).after(dragSrcEl);
    } else {
      do {
        if($(dragDstEl).next().length>0) {
          dragDstEl = $(dragDstEl).next()[0];
        } else {
          $(dragDstEl).after(dragSrcEl);
          return true;
        }
      } while($(dragDstEl).find('input').prop('checked'));
      $(dragDstEl).before(dragSrcEl);
    }
    return true;
  }
  var sortlist = new Sortable($(sender).get(0), {animation: 150, touchStartThreshold: 10, preventOnFilter: false, filter: function(e) {
    var item=$(e.target);
    while(item[0].tagName!='LI') {
      item=item.parent();
    }
    return !item.find('input').prop('checked');
  }, draggable: 'li', onMove: function(e) {
    var item=$(e.related);
    while(item[0].tagName!='LI') {
      item=item.parent();
    }
    return item.find('input').prop('checked');
  } });
//  console.log(sortlist);
//  sortlist._on('click', function(e) {alert('test');});
  $(sender).on('change', 'input', inputClick).on('click','li', function(e) {
    var item=$(e.target);
    while(item[0].tagName!='LI') {
      item=item.parent();
    }
//    item=$(e.target).find('input');
//    item.prop('checked',!item.prop('checked')).trigger('change');
//    e.preventDefault();
  });
  return true;
}

function readInputList(sender) {
  var result = [];
  $(sender).find('input').each(function(i, input) {
    if(input.checked) result.push(input.value);
  });
  return result;
}

function setInputList(sender, values) {
  $(sender).find('input').prop('checked',false);
  for(var i=0; i<values.length; i++) {
    $(sender).find('input').each(function(j, input) {
      if(input.value==values[i]) {
        input.checked=true;
        $(input).trigger('change');
      }
    });
  }
}

function treeList(sender) {

  var tree = $(sender).tree({
                    primaryKey: 'id',
                    uiLibrary: 'bootstrap4',
                    border: 'true',
                    imageCssClassField: 'icon',
                    textField: 'title',
                    childrenField: 'submenu',
                    primaryKey: 'link',
                    checkboxes: true
                });
  $(sender).data('tree',tree);
  return true;
}

function setTreeList(sender, items) {
  $(sender).data('tree').render(items);
}

function checkTreeList(sender, items) {
  var tree = $(sender).data('tree');
  tree.uncheckAll();
  if(items!=null) for(var i=0; i<items.length; i++) {
    tree.check(tree.getNodeById(items[i]));
  }
}

function readTreeList(sender) {
  return $(sender).data('tree').getCheckedNodes();
}

function orderList(sender, onUpdate, selector) {

  if(typeof selector == 'undefined') selector='li';

  Sortable.create($(sender).get(0), {animation: 300, draggable: selector});

  return true;
}

function readOrderList(sender) {
  var result = [];
  $(sender).find('li').each(function(i, input) {
    result.push({id: $(input).find('#id').val(), title: $(input).find('span').html()});
  });
  return result;
}

function setOrderList(sender, values, onRemove) {
  var list = $(sender);
  list.html('');
  for(var i=0; i<values.length; i++) {
    $('<li class="small list-group-item" draggable=true><input type="hidden" id="id" value="'+values[i].id+'"><span>'+values[i].title+'</span><button class="btn btn-danger" style="position: absolute;right: 1.2rem;top: 2px;width: 2.5rem; background-size: 50%; background-repeat: no-repeat; background-position: center center; background-image: url(/img/trashcan.svg);">&nbsp;</button></li>').appendTo(list).find('button').on('click', function(e) {
      line = $(e.target).parent();
      onRemove(sender, line.find('#id').val());
    });
  }
}

function showalert(aclass, atext) {
  $("<div class='alert alert-"+aclass+"'>"+atext+"</div>").appendTo('.alerts').delay((aclass=='success')?700:3000).fadeOut(400, function() {$(this).remove()});
}

function showdialog(caption, text, type, buttons, action) {
  var dialog = $('#messagebox');
  dialog.unbind();
  dialog.find('.modal-title').html(caption);
  dialog.find('.modal-body p').html(text);
  dialog.find('.modal-footer button').hide().unbind().on('click',function(e) {
    dialog.unbind().modal('hide');
    action(e.target.id);
  }).removeClass().addClass('btn');
  for(var i = 0; i<buttons.length; i++) {
    dialog.find('.modal-footer button#'+buttons[i]).show();
  }
  dialog.on('hidden.bs.modal',function(e) {
    action('Cancel');
  });
  var header = dialog.find('.modal-header').removeClass().addClass('modal-header');
  dialog.find('.modal-footer button#OK').addClass('btn-primary');
  dialog.find('.modal-footer button#Yes').addClass('btn-success');
  dialog.find('.modal-footer button#YesToAll').addClass('btn-success');
  dialog.find('.modal-footer button#Copy').addClass('btn-success');
  dialog.find('.modal-footer button#No').addClass('btn-warning');
  dialog.find('.modal-footer button#NoToAll').addClass('btn-warning');
  dialog.find('.modal-footer button#Rename').addClass('btn-warning');
  dialog.find('.modal-footer button#Apply').addClass('btn-success');
  dialog.find('.modal-footer button#Cancel').addClass('btn-danger');
  switch(type) {
    case 'question': {
      header.addClass('bg-light');
    } break;
    case 'information': {
      header.addClass('bg-info text-white');
    } break;
    case 'success': {
      header.addClass('bg-success text-white');
    } break;
    case 'error': {
      header.addClass('bg-danger text-white');
      dialog.find('.modal-footer button').removeClass().addClass('btn');
      dialog.find('.modal-footer button#OK').addClass('btn-warning');
      dialog.find('.modal-footer button#Yes').addClass('btn-danger');
      dialog.find('.modal-footer button#YesToAll').addClass('btn-danger');
      dialog.find('.modal-footer button#Copy').addClass('btn-success');
      dialog.find('.modal-footer button#No').addClass('btn-success');
      dialog.find('.modal-footer button#NoToAll').addClass('btn-success');
      dialog.find('.modal-footer button#Rename').addClass('btn-warning');
      dialog.find('.modal-footer button#Apply').addClass('btn-danger');
      dialog.find('.modal-footer button#Cancel').addClass('btn-success');
    } break;
    case 'warning': {
      header.addClass('bg-warning');
      dialog.find('.modal-footer button').removeClass().addClass('btn');
      dialog.find('.modal-footer button#OK').addClass('btn-warning');
      dialog.find('.modal-footer button#Yes').addClass('btn-warning');
      dialog.find('.modal-footer button#YesToAll').addClass('btn-warning');
      dialog.find('.modal-footer button#Copy').addClass('btn-success');
      dialog.find('.modal-footer button#No').addClass('btn-success');
      dialog.find('.modal-footer button#NoToAll').addClass('btn-success');
      dialog.find('.modal-footer button#Rename').addClass('btn-warning');
      dialog.find('.modal-footer button#Apply').addClass('btn-warning');
      dialog.find('.modal-footer button#Cancel').addClass('btn-success');
    } break;
  }
  dialog.modal('show');
}

if(!Array.prototype.equals) {
  Array.prototype.equals = function (array) {
    // if the other array is a falsy value, return
    if (!array)
        return false;

    // compare lengths - can save a lot of time 
    if (this.length != array.length)
        return false;

    for (var i = 0, l=this.length; i < l; i++) {
        // Check if we have nested arrays
        if (this[i] instanceof Array && array[i] instanceof Array) {
            // recurse into the nested arrays
            if (!this[i].equals(array[i]))
                return false;       
        }           
        else if (this[i] != array[i]) { 
            // Warning - two different object instances will never be equal: {x:20} != {x:20}
            return false;   
        }           
    }       
    return true;
  }
  // Hide method from for-in loops
  Object.defineProperty(Array.prototype, "equals", {enumerable: false});
}

if([].indexOf) {
  var find = function(array, value) {
    return array.indexOf(value);
  }
} else {
  var find = function(array, value) {
    for (var i = 0; i < array.length; i++) {
      if (array[i] === value) return i;
    }
    return -1;
  }
}

function isTouchDevice() {
  return (
    !!(typeof window !== 'undefined' &&
      ('ontouchstart' in window ||
        (window.DocumentTouch &&
          typeof document !== 'undefined' &&
          document instanceof window.DocumentTouch))) ||
    !!(typeof navigator !== 'undefined' &&
      (navigator.maxTouchPoints || navigator.msMaxTouchPoints))
  );
}