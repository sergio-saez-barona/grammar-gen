<?php

namespace config;

require_once 'ebnf/Scanner.php';
require_once 'ebnf/Parser.php';
require_once 'dom/CheckGrammar.php';

use \DOMDocument;
use \DOMElement;
use ebnf\Scanner;
use ebnf\Parser;
use dom\CheckGrammar;

class Config extends \Base {
   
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
   
   public function refresh() {
      $this->timestamp= (new \DateTime("now", new \DateTimeZone('Europe/Madrid')))->format("H:i:s");
      $this->grammar= basename($_POST["grammar"]);
      
      $_SESSION= array();
      
      $this->parse_grammar($_POST["grammar"]);
      if ($this->is_error_empty()) {
         $this->push_info("EBNF grammar loaded OK!");

         $this->check_grammar();
      } // endif

      $this->show("refresh-info");
   }
   
   private function parse_grammar($input_file) {      
      /* Read input file */
      $input_text = file_get_contents($input_file);

	  $_SESSION["input-file"]= $input_file;

      if (false === $input_text || empty($input_text)) {
         $this->push_error("Can't read content from EBNF file '{$input_file}'!");
      } /* endif */

      /* Parse EBNF grammar */
      $scanner = new Scanner($input_text, $input_file);
      $parser  = new Parser($scanner);
      try {
         $this->dom= $parser->parse();
         $_SESSION["dom"] = $this->dom->saveXML();
      } catch (\Exception $e) {
         $this->push_error($e->getMessage());
      }
      
   }
   
   private function check_grammar() {
      $this->checker= new CheckGrammar($this->dom);
      $this->report= $_SESSION["report"]= $this->checker->getReport();       
   }
}

?>
