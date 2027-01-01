<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

/*
 * SourceGrammar.php
 *
 */

namespace Ssaezba\GrammarGen\DOM;

use \DOMDocument;
use \DOMElement;
use Ssaezba\GrammarGen\Input\Type;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class SourceGrammar
{
    const RULE_COLS = 80;
    const MIN_LENGTH = 20;

    private $dom; /* Original DOM */
    private $text = "";
    private $parentStack = array();
    private $symbols = array();

    public function __construct(DOMDocument $dom)
    {

        global $VARS;

        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->symbols = $VARS["out-symbols"];
    }

    private function append($str)
    {
        $this->text .= $str;
    }

    private function sendToParent($str)
    {
        array_push($this->parentStack[count($this->parentStack) - 1], $str);
    }

    private function extractForMe()
    {
        return array_pop($this->parentStack);
    }

    public function beforeVisit(DOMElement $node)
    {
        if ($node->hasChildNodes())
            array_push($this->parentStack, array());
    }

    public function convert()
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor

        $tokendefs = $this->dom->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->process->visit($tokendef);
        } // endfor

        return $this->text;
    }

    public function defaultVisit(DOMElement $node)
    {
        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            $childText = implode(" ", $chunks);
        } else {
            $childText = $node->getAttribute("value");
        } //endif

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent("{$factorname}$childText");
    }

    public function visitRule(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = "\n" . rtrim($childText);
        $childText = str_replace("\n", "\n    ", $childText);

        $name = $node->getAttribute("name");

        if ($node->hasAttribute("comment")) {
            $this->append("(* {$node->getAttribute('comment')} *)\n");
        } // endif
        $this->append("{$name} " . $this->symbols["ASSIGN"] . "$childText .\n\n");
    }

    public function visitTokenDef(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $name = $node->getAttribute("name");

        if ($node->hasAttribute("comment")) {
            $this->append("(* {$node->getAttribute('comment')} *)\n");
        } // endif
        $this->append("{$name} " . $this->symbols["ASSIGN"] . "\n   $childText .\n\n");
    }

    public function visitSequence(DOMElement $node)
    {
        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            $childText = "";
            $offset = 0;
            foreach ($chunks as $chunkText) {
                if (strpos($chunkText, "\n") === false) {
                    $childText .= $chunkText . " ";
                    $offset += strlen($chunkText) + 1;
                } else {
                    $sep = str_repeat(" ", $offset);
                    $childText .= str_replace("\n", "\n" . $sep, $chunkText) . " ";
                }
                if ($offset > self::RULE_COLS) {
                    $childText .= "\n    ";
                    $offset = 4;
                }
            } // endfor
            $childText = rtrim($childText);
        } else {
            $childText = $node->getAttribute("value");
        } //endif

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent("{$factorname}$childText");
    }

    public function visitRepeat(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n", "\n  ", $childText);
        $min_repeat = $node->getAttribute("min");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent("{$factorname}{ $childText }" . (($min_repeat == 0) ? "*" : "+"));
    }

    public function visitGroup(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n", "\n  ", $childText);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent("{$factorname}( $childText )");
    }

    public function visitUserdef(DOMElement $node)
    {
        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $text = trim($node->getAttribute("value"), " ");

        $this->sendToParent("{$factorname}< $text >");
    }

    public function visitOption(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n", "\n  ", $childText);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent("{$factorname}[ $childText ]");
    }

    public function visitChoice(DOMElement $node)
    {
        $chunks = $this->extractForMe();

        $childText = array_shift($chunks);
        $lastText = $childText;
        foreach ($chunks as $chunkText) {
            if (strlen($lastText) < self::MIN_LENGTH and
                $node->parentNode->tagName != Type::RULE) {
                $childText .= " | " . $chunkText;
            } else {
                $childText .= "\n| " . $chunkText;
            }
            $lastText = $chunkText;
        } // endfor

        $this->sendToParent($childText);
    }

    public function visitTerminal(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z0..9'") == "") {
            $this->sendToParent("\"$text\"");
        } else {
            $this->sendToParent("'$text'");
        }
    }

    public function visitRegexp(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        $this->sendToParent("/$text/");
    }
}
