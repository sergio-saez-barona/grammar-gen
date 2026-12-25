<?php
/*
 * ConvertGrammar.php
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

/**
 * Converts a DOM EBNF grammar in a simpler DOM grammar (similar to BNF)
 */
class ConvertGrammar
{

    public $error = false; /* Indicates if there were some errors during converting process */

    private $src; /* Original DOM */
    private $dom; /* Generated DOM from the original grammar */

    private $syntax; /* Syntax roo node */
    private $current; /* Current rule */
    private $counters = array();

    private $flags = null;

    private $default_terminals = array();
    private $defined_terminals = array();

    private $names = array(
        "repeat" => "list"
    );

    const DEFAULT_META = "xis/bnf v2.0 http://muses.upv.es/ebnf/ gpl3";

    public function __construct(DOMDocument $src)
    {

        global $TERMINALS, $FLAGS;

        $this->dom = new DOMDocument();
        $this->src = $src;
        $this->process = new DOMVisitor($this);

        $this->flags = $FLAGS;

        if (isset($TERMINALS) and get_array_value($this->flags, "convert-default-terminals", true))
            $this->default_terminals = array_flip($TERMINALS);
        else
            $this->default_terminals = array();

    }

    public function convert($stop_on_error = false)
    {
        $this->syntax = $this->dom->createElement(Type::GRAMMAR);
        $this->syntax->setAttribute('type', "bnf");
        if ($this->src->childNodes->item(0)->hasAttribute("title")) {
            $title = $this->src->childNodes->item(0)->getAttribute("title");
            $this->syntax->setAttribute('title', $title);
        }
        $this->syntax->setAttribute('meta', self::DEFAULT_META);
        $this->dom->appendChild($this->syntax);

        $this->findTerminals();

        /* Convert rules */
        $rules = $this->src->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->current = $this->dom->importNode($rule, true);
            $this->syntax->appendChild($this->current);
            $this->process->visit($this->current);
        } // endfor

        /* Convert tokendefs */
        $tokendefs = $this->src->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->current = $this->dom->importNode($tokendef, true);
            $this->syntax->appendChild($this->current);
            $this->process->visit($this->current);
        } // endfor

        if ($stop_on_error) {
            cdt_fatal_error("Some gramatical error was found during convertion process. STOP.");
        }

        return $this->dom;
    }

    private function findTerminals()
    {
        $tokendefs = $this->src->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            if ($tokendef->firstChild->tagName == Type::TERMINAL) {
                $termtext = $tokendef->firstChild->getAttribute("value");
                $termname = $tokendef->getAttribute("name");
                $this->defined_terminals[$termtext] = $termname;
            }
        } // endfor
    }

    private function isDisabled($name)
    {
        return !get_array_value($this->flags, "convert-{$name}", true);
    }

    private function getCounter($name)
    {
        if (!isset($this->counters[$name])) {
            $this->counters[$name] = 0;
        } else {
            $this->counters[$name]++;
        } // endif

        return $this->counters[$name];
    }

    private function getName(DOMElement $node)
    {
        if ($node->tagName == Type::RULE || $node->tagName == Type::TOKENDEF)
            return $node->getAttribute("name");

        if (isset($this->names[$node->tagName]))
            $nodetype = $this->names[$node->tagName];
        else
            $nodetype = $node->tagName;

        if ($node->hasAttribute("name")) {
            return "{$nodetype}_{$node->getAttribute('name')}_in_{$this->getName($this->current)}";
        } else {
            return "{$nodetype}_{$this->getCounter($node->tagName)}_in_{$this->getName($this->current)}";
        } // endif

    }

    public function visitRule(DOMElement $node)
    {
        $this->counters = array();

        $node->setAttribute("type", "rule");
    }

    public function visitTokenDef(DOMElement $node)
    {
        $node->setAttribute("type", "tokendef");
    }

    public function visitGroup(DOMElement $node)
    {
        if ($this->isDisabled($node->tagName)) return;

        $parent = $node->parentNode;

        $nodename = $this->getName($node);

        /* Replaces current node by an identifier */
        $newnode = $this->dom->createElement(Type::IDENTIFIER);
        $newnode->setAttribute("value", $nodename);
        $newnode->setAttribute("type", "group");
        $parent->replaceChild($newnode, $node);

        /* Generates a new rule */
        $newrule = $this->dom->createElement(Type::RULE);
        $newrule->setAttribute("name", $nodename);
        $newrule->setAttribute("type", "group");
        $this->syntax->appendChild($newrule);

        /* A group has only one child: sequence, choice */
        $newrule->appendChild($node->childNodes->item(0));
    }

    public function visitOption(DOMElement $node)
    {
        if ($this->isDisabled($node->tagName)) return;

        $parent = $node->parentNode;

        $nodename = $this->getName($node);

        /* Replaces current node by an identifier */
        $newnode = $this->dom->createElement(Type::IDENTIFIER);
        $newnode->setAttribute("value", $nodename);
        $newnode->setAttribute("type", "option");
        $parent->replaceChild($newnode, $node);

        /* Generates a new rule */
        $newrule = $this->dom->createElement(Type::RULE);
        $newrule->setAttribute("name", $nodename);
        $newrule->setAttribute("type", "option");
        $this->syntax->appendChild($newrule);

        $newchoice = $this->dom->createElement(Type::CHOICE);
        $newrule->appendChild($newchoice);

        /* An option has only one child: sequence, choice */
        $newchoice->appendChild($node->childNodes->item(0));
        $newchoice->appendChild($this->dom->createElement(Type::NONE));

    }

    public function visitRepeat(DOMElement $node)
    {
        if ($this->isDisabled($node->tagName)) return;

        $parent = $node->parentNode;
        $min_repeat = $node->getAttribute("min");

        $nodename = $this->getName($node);

        /* New node will be an identifier */
        $newnode = $this->dom->createElement(Type::IDENTIFIER);
        $newnode->setAttribute("value", $nodename);
        $newnode->setAttribute("type", "repeat");

        /* Generates a new rule */
        $newrule = $this->dom->createElement(Type::RULE);
        $newrule->setAttribute("name", $nodename);
        $newrule->setAttribute("type", "repeat");
        $this->syntax->appendChild($newrule);

        /* The new rule contains a choice */
        $newchoice = $this->dom->createElement(Type::CHOICE);
        $newrule->appendChild($newchoice);

        /* First element of the new choice is a sequence */
        $newsequence = $this->dom->createElement(Type::SEQUENCE);
        $newchoice->appendChild($newsequence);

        /* A repeat has only one child: sequence, choice */
        $repeatChild = $node->childNodes->item(0);

        /* TODO: Contains a choice? It could be problematic. Think about it and solve it! */
        switch ($repeatChild->tagName) {
            case Type::SEQUENCE:
                /* If it contains a sequence incorporated its nodes to the new sequence */
                foreach ($repeatChild->childNodes as $child) {
                    $newsequence->appendChild($child->cloneNode(true));
                } // endfor
                break;
            case Type::CHOICE:
                $newname = $this->getName($repeatChild);

                /* Move choice node to a different rule */
                $newrule = $this->dom->createElement(Type::RULE);
                $newrule->setAttribute("name", $newname);
                $newrule->setAttribute("type", "group");
                $this->syntax->appendChild($newrule);

                $newrule->appendChild($repeatChild);

                /* Adds new group identifier to the list sequence */
                $anothernode = $this->dom->createElement(Type::IDENTIFIER);
                $anothernode->setAttribute("value", $newname);
                $anothernode->setAttribute("type", "group");
                $newsequence->appendChild($anothernode);

                $repeatChild = $anothernode;
                break;
            default:
                /* single node */
                $newsequence->appendChild($repeatChild);
        } // endswitch

        $newsequence->appendChild($newnode->cloneNode(true));

        if ($min_repeat == 0) {
            /* Possibly empty lists: { something }* */
            $newchoice->appendChild($this->dom->createElement(Type::NONE));
        } else {
            /* Non-empty lists: { something }+ */
            $newchoice->appendChild($repeatChild->cloneNode(true));
        }

        /* Replaces current node by an identifier */
        $parent->replaceChild($newnode, $node);

    }

    public function visitTerminal(DOMElement $node)
    {
        if ($this->current->tagName == Type::TOKENDEF) return;

        $parent = $node->parentNode;
        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z") == "") {
            if ($this->isDisabled("keyword")) return;

            /* Keyword */
            $nodename = strtoupper($text);

            /* New node will be a tokenid */
            $newnode = $this->dom->createElement(Type::TOKENID);
            $newnode->setAttribute("value", $nodename);
            $newnode->setAttribute("type", "keyword");

            /* Generates a new tokendef */
            $newrule = $this->dom->createElement(Type::TOKENDEF);
            $newrule->setAttribute("name", $nodename);
            $newrule->setAttribute("type", "keyword");
            $this->syntax->appendChild($newrule);

            /* The new tokendef contains only the terminal */
            $newterminal = $this->dom->createElement(Type::TERMINAL);
            $newterminal->setAttribute("value", $text);
            $newrule->appendChild($newterminal);

            /* Replaces current node by the new tokenid */
            $parent->replaceChild($newnode, $node);

        } elseif (preg_match("/^[^A-Za-z]*$/", $text)) {
            if ($this->isDisabled("tokenid")) return;

            /* Symbol terminal */
            if (!isset($this->default_terminals[$text]) && !isset($this->defined_terminals[$text])) {
                $this->raiseError("Undefined terminal '$text'. Define it or disable 'convert.tokenid' flag", $node->getAttribute("position"));
            }

            if (!isset($this->defined_terminals[$text])) {
                $nodename = $this->default_terminals[$text];

                /* Define the new terminal */
                $newrule = $this->dom->createElement(Type::TOKENDEF);
                $newrule->setAttribute("name", $nodename);
                $newrule->setAttribute("type", "terminal");
                $this->syntax->appendChild($newrule);

                /* The new tokendef contains only the terminal */
                $newterminal = $this->dom->createElement(Type::TERMINAL);
                $newterminal->setAttribute("value", $text);
                $newrule->appendChild($newterminal);

                /* The new termnial is defined from now on */
                $this->defined_terminals[$text] = $nodename;
            }

            $nodename = $this->defined_terminals[$text];

            /* New node will be a tokenid */
            $newnode = $this->dom->createElement(Type::TOKENID);
            $newnode->setAttribute("value", $nodename);
            $newnode->setAttribute("type", "terminal");

            /* Replaces current node by the new tokenid */
            $parent->replaceChild($newnode, $node);
        }
    }

    protected function raiseError($msg, $pos)
    {
        $this->error = true;
        echo "$pos: Conversion error: {$msg}.\n";
        exit;
    }

}
