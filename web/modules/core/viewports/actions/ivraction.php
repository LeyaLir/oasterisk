<?php

namespace core;

class IVRActionViewPort extends \view\ViewPort {

  public static function getViewLocation() {
    return 'ivr/action';
  }

  public static function getAPI(){
    return 'ivr/action';
  }

  public function implementation() {
    ?>
      <script>
      
      async function init(parent, data) {
        this.id = null;
        this.title = new widgets.input(parent, {id: 'title', pattern: '[^:;*$%^#@]+', placeholder: _('Приветствие')}, _('Наименование'));

        this.steps = new widgets.section(parent, null);        
        this.steps.collection = new widgets.collection(this.steps, {id: 'steps', options: [true], value: [], expand: true, entry: 'action', select: 'action'}, null);
      
        this.actions = new widgets.section(parent, null);        
        //this.actions.collection = new widgets.collection(this.actions, {id: 'actions', options: [true], value: [], expand: true, entry: 'action', select: 'action'}, null);
      }


    <?php
  }
}

?>