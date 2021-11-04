var sidebar_showing=false;

function sidebar_collapse_show(e) {
 $(e.target).parents('.sidebar').addClass('active');
 console.log(e);
 sidebar_showing=true;
}

function sidebar_collapse_shown(e) {
 sidebar_showing=false;
}

function sidebar_collapse_hide(e) {
 if(sidebar_showing) return;
 var sidebar = $(e.target).parents('.sidebar');
 var elems=sidebar.find('div > ul > li > a[aria-expanded="true"]');
 if((elems.length==1)&&(elems.prop('hash')=='#'+e.target.id)) sidebar.removeClass('active');
}

function sidebar_toggle(obj) {
  var hasclass=$(obj).toggleClass("toggled").hasClass("toggled");
  $(obj).find("i").toggleClass("oi-fullscreen-exit oi-fullscreen-enter");
  return hasclass;
}

function leftsidebar_toggle() {
  var hasclass=sidebar_toggle('#sidebarCollapse');
  window.localStorage.setItem('hidesidebar', hasclass);
}

$(document).on('show.bs.collapse', '.sidebar .collapse', function(e) { sidebar_collapse_show(e)});
$(document).on('shown.bs.collapse', '.sidebar .collapse', function(e) { sidebar_collapse_shown(e)});
$(document).on('hide.bs.collapse', '.sidebar .collapse', function(e) { sidebar_collapse_hide(e)});

if(window.localStorage.getItem('hidesidebar')=="true") {
  var obj = $('.sidebar').addClass('toggled').find('ul.list-unstyled-bottom li:first-child a');
  obj.find("i").toggleClass("oi-fullscreen-exit oi-fullscreen-enter");
}
