<?php

namespace table;

class Table extends \Base {
   
   public $rules= array();

   public function __construct(array &$state) {
      parent::__construct(__NAMESPACE__, $state);
   } /* end __construct */
 
   public function main() {      
      $this->import("main:index");
   }
   
   public function page() {
      if (!isset($_SESSION["report"]["rules"])) {
         echo "<p id='message-table'>No EBNF grammar loaded. 'Table of Rules' has no contents.</p>";
         return;
      }
      
      if (isset($_SESSION["report"]["rules"])) {
         $this->rules= $_SESSION["report"]["rules"];
      } else {
         $this->rules= array();
      } // endif
      
      if (isset($_SESSION["report"]["tokendefs"])) {
         $this->tokendefs= $_SESSION["report"]["tokendefs"];
      } else {
         $this->tokendefs= array();
      } // endif
      
      $this->show("page");
   }
        
}

?>
