<?php

namespace output;

require_once 'dom/SourceGrammar.php';

use \DOMDocument;
use \DOMElement;
use dom\SourceGrammar;

class Output extends \Base {
   
   public $dom = null;
   public $report = null;

   public function __construct(array &$state) {
      parent::__construct(__NAMESPACE__, $state);
   } /* end __construct */
 
   public function main() {      
	  // prepare de information
	  
	  // Import main template and locally define 'page' template
      $this->import("main:index");
   }
        
   public function page() {
      $this->show("page");
   }
   
   public function getSource() {
   
   }
}

?>
