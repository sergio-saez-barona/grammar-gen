<?php
/*
 * SimplifyGrammar.php
 *
 * Copyright 2013 Sergio Saez <ssaez@disca.upv.es>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 * MA 02110-1301, USA.
 *
 *
 */

namespace dom;

/**
 * @see Type
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . '../ebnf/Type.php';

/**
 * @see DOMVisitor
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . 'DOMVisitor.php';

use \DOMDocument;
use \DOMElement;
use ebnf\Type;
use dom\DOMVisitor;

 /**
  * Converts a DOM EBNF grammar in a simpler DOM grammar (similar to BNF)
  */
 class SimplifyGrammar {

   public $error= false; /* Indicates if there were some errors during converting process */

   private $src; /* Original DOM */
   private $dom; /* Generated DOM from the original grammar */

   private $syntax; /* Syntax root node */
   private $current; /* Current rule */
   private $counters= array();

   private $flags= null;

   const DEFAULT_META = "xis/bnf v2.0 http://muses.upv.es/ebnf/ gpl3";

   public function __construct(DOMDocument $src) {

      global $TERMINALS, $FLAGS;

      $this->dom= new DOMDocument();
      $this->src= $src;
      $this->process= new DOMVisitor($this);

      $this->flags= $FLAGS;
      
      $this->leafNodes= array();
   }

   public function convert($stop_on_error= false) {
      $this->syntax = $this->dom->createElement(Type::SYNTAX);
      $this->syntax->setAttribute('type', "ebnf");
      
      if ($this->src->childNodes->item(0)->hasAttribute("title")) {
         $title= $this->src->childNodes->item(0)->getAttribute("title");
         $this->syntax->setAttribute('title', $title);
      }
      
      $this->syntax->setAttribute('meta', self::DEFAULT_META);
      $this->dom->appendChild($this->syntax);

      $this->findLeaves();

      /* Convert rules */
      $rules = $this->src->getElementsByTagName(Type::RULE);
      foreach ($rules as $rule) {
         $this->current= $this->dom->importNode($rule, true);
         $this->syntax->appendChild($this->current);
         $this->process->visit($this->current);
      } // endfor

      /* Copy tokendefs */
      $tokendefs = $this->src->getElementsByTagName(Type::TOKENDEF);
      foreach ($tokendefs as $tokendef) {
         $this->current= $this->dom->importNode($tokendef, true);
         $this->syntax->appendChild($this->current);
      } // endfor

      if ($stop_on_error) {
         cdt_fatal_error("Some gramatical error was found during convertion process. STOP.");
      }

      return $this->dom;
   }

   private function findLeaves() {
      $rules = $this->src->getElementsByTagName(Type::RULE);
      foreach ($rules as $rule) {
         if ($rule->firstChild->tagName == Type::IDENTIFIER or 
             $rule->firstChild->tagName == Type::TOKENID) {
            $ruletext= $rule->firstChild->getAttribute("value");
            $rulename= $rule->getAttribute("name");
            $this->leafNodes[$rulename]["value"]= $ruletext;
            $this->leafNodes[$rulename]["type"]= $rule->firstChild->tagName;
         }
      } // endfor
   }

   public function visitIdentifier(DOMElement $node) {
      if (!$node->hasAttribute("name") ) {
         $value= $node->getAttribute("value");
         if (isset($this->leafNodes[$value])) {
            
            $parent= $node->parentNode;
            $info= $this->leafNodes[$value];

            /* Replaces current node by leafNode value */
            $newnode= $this->dom->createElement($info["type"]);
            $newnode->setAttribute("value", $info["value"]);
            $newnode->setAttribute("name", $value);
            // Copy position info, but the column is not valid any more since refers to the original input file
            $newnode->setAttribute("position", $node->getAttribute("position"));
            
            $parent->replaceChild($newnode, $node);
         } // endif
      } // endif
      
   }

   protected function raiseError($msg, $pos) {
      $this->error= true;
      echo "$pos: Conversion error: {$msg}.\n";
      exit;
   }

 }

?>
