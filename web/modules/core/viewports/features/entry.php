<?php

namespace core;

class FeaturesCustomEntry extends \view\ViewPort {

  public static function getViewLocation() {
    return 'features/custom/entry';
  }

  public static function getAPI(){
    return 'features/custom/entry';
  }

  public function implementation() {
    ?>
      <script>
      
      async function init(parent, data) {

        let prototype = Object.getPrototypeOf(this);

        if((typeof parent.widget.applications != 'undefined') && (typeof prototype.applications == 'undefined')) prototype.applications = parent.widget.applications;
        if(typeof prototype.applications == 'undefined') prototype.applications = await this.asyncRequest('actions', null, 'rest/dialplan');
        if(typeof parent.widget.applications == 'undefined') parent.widget.applications = prototype.applications;
        
        this.label = new widgets.input(parent, {id: 'id', inline: true, placeholder: _('Укажите имя')});
        if (viewMode!='expert'){
          this.label.hide();
        } else {
          this.label.show();
        }
        this.dtmf = new widgets.input(parent, {id: 'dtmf', inline: true, pattern: '[0-9*#A-D]+', placeholder: _('Укажите номер')});

        this.activateon = new widgets.select(parent, {id: 'activateon', inline: true, options: [{id: 'self', title: _('Себя')}, {id: 'peer', title: _('Другой стороны')}]});

        this.action = new widgets.select(parent, {id: 'action', inline: true, options: prototype.applications, value: null});

        this.actiondata = new widgets.section(parent, {id: 'actiondata', inline: true});
        
        dtmf.onInput = this.dtmfInput;
      }

      function dtmfInput(sender, data) {
        let alreadyexists = false;
        let actions = this.parent.widget.getValue();
        actions.forEach(action => {
          if(action.dtmf == data.value) alreadyexists = true;
        });
        if(alreadyexists&&(viewMode!='expert')) sender.invalid();
        else sender.unvalid();
      }

    <?php
  }
}

?>