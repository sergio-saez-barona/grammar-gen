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

namespace Ssaezba\GrammarGen\DOM;

use \DOMDocument;
use \DOMElement;
use Ssaezba\GrammarGen\Input\Type;
use Ssaezba\AppSupport\Support\Facades\Log;

/**
 * Converts a DOM EBNF grammar in a simpler DOM grammar (similar to BNF)
 */
class SimplifyGrammar
{

    const DEFAULT_META = "xis/bnf v2.0 http://muses.upv.es/ebnf/ gpl3"; /* Indicates if there were some errors during converting process */
    public $error = false; /* Original DOM */
    private $src; /* Generated DOM from the original grammar */
    private $dom; /* Syntax root node */
    private $syntax; /* Current rule */
    private $current;
    private $flags = null;
    private $composedRules = [];
    private $leafRules = [];

    public function __construct(DOMDocument $src)
    {

        global $FLAGS;

        $this->dom = new DOMDocument();
        $this->src = $src;
        $this->process = new DOMVisitor($this);

        $this->flags = $FLAGS;

    }

    public function convert($stop_on_error = false)
    {
        $this->syntax = $this->dom->createElement(Type::GRAMMAR);
        $this->syntax->setAttribute('type', "ebnf");

        if ($this->src->childNodes->item(0)->hasAttribute("title")) {
            $title = $this->src->childNodes->item(0)->getAttribute("title");
            $this->syntax->setAttribute('title', $title);
        }

        $this->syntax->setAttribute('meta', self::DEFAULT_META);
        $this->dom->appendChild($this->syntax);

        $this->findLeaves();

        /* Simplify rules */
        $rules = $this->src->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->current = $this->dom->importNode($rule, true);
            $this->syntax->appendChild($this->current);
            $this->process->visit($this->current);
        } // endfor

        /* Copy tokendefs */
        $tokendefs = $this->src->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->current = $this->dom->importNode($tokendef, true);
            $this->syntax->appendChild($this->current);
        } // endfor

        if ($stop_on_error) {
            Log::critical("Some gramatical error was found during convertion process. STOP.");
        }

        return $this->dom;
    }

    private function findLeaves()
    {
        $this->findInternalNodes();

        $rules = $this->src->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            if ($this->checkifLeaveRule($rule)) {
                $rulename = $rule->getAttribute("name");
                Log::info("LEAF: {$rulename}");
                $this->leafRules[$rulename] = $rule;
            }
        } // endfor
    }

    private function findInternalNodes()
    {
        $identifiers = $this->src->getElementsByTagName(Type::IDENTIFIER);
        foreach ($identifiers as $identifier) {
            $this->markRule($identifier);
        }
    }

    private function markRule(DOMElement $element)
    {
        $parent = $element->parentNode;
        if ($parent->tagName == Type::RULE) {
            $this->composedRules[$parent->getAttribute("name")] = true;
            return;
        }

        $this->markRule($parent);
    }

    private function checkifLeaveRule(DOMElement $rule): bool
    {
        return !isset($this->composedRules[$rule->getAttribute("name")]);
    }

    public function visitIdentifier(DOMElement $node)
    {
        if (!$node->hasAttribute("name")) {
            $value = $node->getAttribute("value");
            if (isset($this->leafRules[$value])) {

                $parent = $node->parentNode;
                /** @var DOMElement $info */
                $info = $this->leafRules[$value];

                if (count($info->childNodes) == 1) {
                    $newnode = $this->dom->importNode($info->firstChild, true);
                } else {
                    /* Replaces current node by leafNode value */
                    $newnode = $this->dom->createElement(Type::GROUP);
                    // $newnode->setAttribute("name", $info->getAttribute("name"));
                    // Copy position info, but the column is not valid any more since refers to the original input file
                    $newnode->setAttribute("position", $node->getAttribute("position"));

                    $newnode->appendChild($this->dom->importNode($info->firstChild, true));
                }

                $parent->replaceChild($newnode, $node);
            } // endif
        } // endif

    }

    protected function raiseError($msg, $pos)
    {
        $this->error = true;
        echo "$pos: Conversion error: {$msg}.\n";
        exit;
    }

}
