<?php

namespace main;

class Main extends \Base {

   public function __construct(array &$state) {
      parent::__construct(__NAMESPACE__, $state);
   } /* end __construct */
 
   public function init() {      
      $this->show("index");
   }
        
}

?>
