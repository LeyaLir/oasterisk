<?php

namespace core;

abstract class ViewModule extends MenuModule {

  abstract public function scripts();

  abstract public function render();

}

?>