<?php

namespace view;

/**
 * @see HtmlGrammar
 */
require_once 'dom/HtmlGrammar.php';

use \DOMDocument;
use \DOMElement;
use dom\HtmlGrammar;
use ebnf\Type;

class View extends \Base {

   public function __construct(array &$state) {
      parent::__construct(__NAMESPACE__, $state);
   } /* end __construct */
 
   public function main() {      
      $this->import("main:index");
   }
   
   public function page() {
      if (isset($_SESSION["dom"])) {
         //$dom= DOMDocument::loadXML($_SESSION["dom"]);
         //$html= new HtmlGrammar($dom);
         //$frule= $dom->getElementsByTagName(Type::RULE)->item(0);
         //$nodename= $frule->getAttribute("name");
         //$this->grammar_text= $html->getNodeId($nodename);
         $this->grammar_text= "<p id='message-view'>No grammar token has been selected.</p>";
      } else {
         $this->grammar_text= "<p id='message-view'>No EBNF grammar loaded. 'Grammar View' has no contents.</p>";
      }
      $this->show("page");
   }

   public function token($args) {
      if (isset($_SESSION["dom"])) {
         $dom= DOMDocument::loadXML($_SESSION["dom"]);
         $html= new HtmlGrammar($dom);
         
         if ($args[0] == "tokendef")
            $nodename= strtoupper($args[1]);
         else 
            $nodename= $args[1];
         
         $this->grammar_text= $html->getNodeId($nodename);
      } else {
         $this->grammar_text= "<p id='message-view'>No EBNF grammar loaded. 'Grammar View' has no contents.</p>";
      }
      $this->show("page");
   }
        
}

?>
