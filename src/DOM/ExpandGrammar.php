<?php
/*
 * ExpandGrammar.php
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

namespace IGrammar\DOM;

use \DOMDocument;
use \DOMElement;
use IGrammar\EBNF\Type;

/**
 * Converts a DOM EBNF grammar in a single rule grammar with all the non-terminals inlined
 */
class ExpandGrammar
{

    public $error = false; /* Indicates if there were some errors during filtering process */

    private $src; /* Original DOM */
    private $dom; /* Generated DOM from the original grammar */

    private $rootname = "first-rule"; /* Name of the root rule */
    private $rulename = "";
    private $rules = array();
    private $tokendefs = array();
    private $tokenids = array();

    private $visited = array();
    private $expanded = array();
    private $node = null;
    private $pendingrules = array();

    private $current; /* Current rule */

    const DEFAULT_META = "xis/bnf v2.0 http://muses.upv.es/ebnf/ gpl3";

    public function __construct(DOMDocument $src)
    {

        global $VARS;

        $this->dom = new DOMDocument();
        $this->src = $src;
        $this->process = new DOMVisitor($this);

        if (isset($VARS["root-rule"])) {
            $this->rootname = $VARS["root-rule"];
        }

        if ($this->rootname == "first-rule") {
            /* It uses the first rule */
            $rules = $this->src->getElementsByTagName(Type::RULE);
            $this->rootname = $rules->item(0)->getAttribute("name");
        }

        $this->rulename = $this->rootname;
    }

    public function convert($stop_on_error = false)
    {

        $this->syntax = $this->dom->createElement(Type::SYNTAX);
        $this->syntax->setAttribute('type', $this->src->firstChild->getAttribute("type"));
        if ($this->src->firstChild->hasAttribute("title")) {
            $title = $this->src->firstChild->getAttribute("title");
            $this->syntax->setAttribute('title', $title);
        }
        $this->syntax->setAttribute('meta', self::DEFAULT_META);
        $this->dom->appendChild($this->syntax);

        /* Get rules */
        $rules = $this->src->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->rules[$rule->getAttribute('name')] = $rule;
        } // endfor

        /* Get tokendefs */
        $tokendefs = $this->src->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->tokendefs[$tokendef->getAttribute('name')] = $tokendef;
        } // endfor

        if (!isset($this->rules[$this->rootname])) {
            cdt_fatal_error("Root rule '{$this->rootname}' is not defined!");
        }

        // Process root node

        // Add sthe root rule to the grammar
        $rulenode = $this->dom->importNode($this->rules[$this->rootname], true);
        $this->syntax->appendChild($rulenode);

        // Process this rule node
        $this->process->visit($rulenode);

        while ((list($rulename, $rulenode) = array_shift($this->pendingrules)) !== null) {
            cdt_debug("  Processing '$rulename'");
            $this->process->visit($rulenode);
        } // endwhile

        // Adds the required tokenids
        foreach ($this->tokenids as $lexname) {
            $this->syntax->appendChild($this->dom->importNode($this->tokendefs[$lexname], true));
        }

        if ($stop_on_error) {
            cdt_fatal_error("Some gramatical error was found during expanding process. STOP.");
        }

        return $this->dom;
    }

    private function alreadyExpanded(DOMElement $node, $nodename)
    {
        $parent = $node->parentNode;
        if ($parent->getAttribute("name") == $nodename and $parent->getAttribute("type") == "rule")
            return true;

        if ($parent->tagName == Type::RULE)
            return false;

        return $this->alreadyExpanded($parent, $nodename);
    }

    public function visitTokenId(DOMElement $node)
    {
        $nodename = $node->getAttribute("value");
        if (!isset($this->tokendefs[$nodename])) {
            $this->raiseError("TokenDef '$nodename' is not defined", $node->getAttribute("position"));
        } elseif (!isset($this->visited[$nodename]) || ($this->visited[$nodename] === false)) {
            $this->tokenids[] = $node->getAttribute("value");
            $this->visited[$nodename] = true;
        } // endif
    }

    public function visitIdentifier(DOMElement $node)
    {
        $parent = $node->parentNode;
        $nodename = $node->getAttribute("value");

        if (!isset($this->rules[$nodename])) {
            $this->raiseError("Rule '$nodename' is not defined", $node->getAttribute("position"));
        } elseif (!$this->alreadyExpanded($node, $nodename)) {
            /* Replaces current node by its corresponding rule */
            $refrule = $this->dom->importNode($this->rules[$nodename], true);
            $replacement = $refrule->firstChild->cloneNode(true);

            $newnode = $this->dom->createElement(Type::GROUP);
            $newnode->setAttribute("name", "$nodename");
            $newnode->setAttribute("type", "rule");
            $newnode->appendChild($replacement);
            $parent->replaceChild($newnode, $node);

            $this->pendingrules[] = array($nodename, $replacement);
        } elseif ($nodename != $this->rootname) {

        } // endif
    }

    protected function raiseError($msg, $pos)
    {
        $this->error = true;
        echo "$pos: Expanding error: {$msg}.\n";
        exit;
    }

}
