<?php
/*
 * FilterGrammar.php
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

namespace Ssaezba\GrammarGen\DOM;

use \DOMDocument;
use \DOMElement;
use Ssaezba\GrammarGen\Input\Type;
use Ssaezba\AppSupport\Support\Facades\Log;

/**
 * Converts a DOM EBNF grammar in a simpler DOM grammar (similar to BNF)
 */
class FilterGrammar
{

    public $error = false; /* Indicates if there were some errors during filtering process */

    private $src; /* Original DOM */
    private $dom; /* Generated DOM from the original grammar */

    private $rootname = "first-rule"; /* Name of the root rule */
    private $rules = array();
    private $tokendefs = array();
    private $visited = array();
    private $identifiers = array();
    private $tokenids = array();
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
    }

    public function convert($stop_on_error = false)
    {

        $this->syntax = $this->dom->createElement(Type::GRAMMAR);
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

        $this->pendingrules = array($this->rootname);
        $this->visited[$this->rootname] = true;

        while (($rulename = array_shift($this->pendingrules)) !== null) {
            $node= $this->rules[$rulename];
            $this->process->visit($node);
        } // endwhile

        /** @var DOMElement $rule */
        foreach ($this->rules as $rule) {
            $rulename = $rule->getAttribute("name");
            if (isset($this->visited[$rulename])) {
                $node = $this->dom->importNode($this->rules[$rulename], true);
                $this->syntax->appendChild($node);
            }
        }

        foreach ($this->tokenids as $lexname) {
            $this->syntax->appendChild($this->dom->importNode($this->tokendefs[$lexname], true));
        }

        if ($stop_on_error) {
            cdt_fatal_error("Some gramatical error was found during filtering process. STOP.");
        }

        return $this->dom;
    }

    public function visitTokenId(DOMElement $node)
    {
        $nodename = $node->getAttribute("value");
        if (isset($this->tokendefs[$nodename]) and
            (!isset($this->visited[$nodename]) or ($this->visited[$nodename] === false))) {
            $this->tokenids[] = $node->getAttribute("value");
            $this->visited[$nodename] = true;
        } // endif
    }

    public function visitIdentifier(DOMElement $node)
    {
        $nodename = $node->getAttribute("value");
        if (isset($this->rules[$nodename]) and
            (!isset($this->visited[$nodename]) or ($this->visited[$nodename] === false))) {
            $this->pendingrules[] = $nodename;
            $this->visited[$nodename] = true;
        } // endif
    }

    protected function raiseError($msg, $pos)
    {
        $this->error = true;
        echo "$pos: Filtering error: {$msg}.\n";
    }

}
