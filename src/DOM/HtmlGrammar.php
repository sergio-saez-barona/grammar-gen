<?php
/*
 * HtmlGrammar.php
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
use \DOMXPath;
use IGrammar\EBNF\Type;

use IGrammar\Support\HtmlHelper;
use IGrammar\Support\Tags;

/**
 * Converts a DOM EBNF grammar into HTML report
 */
class HtmlGrammar extends Tags
{
    const DEFAULT_TITLE = "EBNF grammar railroad";
    const ASSIGN = "::=";

    private $dom; /* Original DOM */
    private $process; /* DOMVisitor */
    private $svg; /* SVG generator */

    private $text = "";
    private $parentStack = array();

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->svg = new SVGGrammar();
    }

    private function append($str)
    {
        $this->text .= $str;
    }

    private function sendToParent($text)
    {
        if (count($this->parentStack) == 0) {
            $trace = debug_backtrace();
            trigger_error("Empty parentStack. Trace:\n" . print_r($trace, true), E_USER_NOTICE);
        }

        array_push($this->parentStack[count($this->parentStack) - 1], "$text");
    }

    private function extractForMe()
    {
        return array_pop($this->parentStack);
    }

    public function beforeVisit(DOMElement $node)
    {
        /* This node needs information back from its childs */
        if ($node->hasChildNodes())
            array_push($this->parentStack, array());
    }

    public function convert($inline = false)
    {

        $this->append($this->dom->firstChild->getAttribute("type") . " ");

        if ($this->dom->firstChild->hasAttribute("title")) {
            $title = $this->dom->firstChild->getAttribute("title");
        } else {
            $title = self::DEFAULT_TITLE;
        } // endif

        ob_start();
        if (!$inline)
            HtmlHelper::header($title);

        $this->compact_h1($title);

        $this->compact_h2("Rule definitions");

        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor

        $this->compact_h2("TokenId definitions");

        $tokendefs = $this->dom->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->process->visit($tokendef);
        } // endfor

        if (!$inline)
            HtmlHelper::footer($title);

        return ob_get_clean();
    }

    /**
     * Renders the HTMl of a node: rule or tokendef
     */
    public function getNodeId($nodeId)
    {
        $xpath = new DOMXPath($this->dom);
        $node = $xpath->query("//*[@id='$nodeId']")->item(0);
        if ($node === NULL) {
            $return = "<p>ERROR: Node with id '$nodeId' not found!</p>";
            return $return;
        }

        ob_start();
        $this->process->visit($node);
        return ob_get_clean();

    } // end getNode

    public function getNode($node)
    {

        ob_start();
        $this->process->visit($node);
        return ob_get_clean();

    } // end getNode


    public function visitRule(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n|", "</code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code>", $childText);
        $name = $node->getAttribute("name");

        $this->open_div("#rule-$name");

        HtmlHelper::tokenHeader($this, "rule", $name);

        /* Insert SVG raildroad for this rule */
        $this->open_div(".railroad");
        $this->show($this->svg->render($node, $node->getAttribute("name")));
        $this->close_div();

        /* Inserts HTML rule description */
        $this->open_table(".rule");
        $this->open_tr();
        $this->compact_td("<code>$name</code>", ".name");
        $this->compact_td("<code>" . self::ASSIGN . "</code>", ".assign");
        $this->compact_td("<code>$childText</code>", ".def");
        $this->close_tr();
        $this->close_table();

        if ($node->hasAttribute("comment")) {
            $this->compact_p(ucfirst($node->getAttribute('comment')));
        } // endif

        $this->close_div();

    }

    public function visitTokenDef(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $name = $node->getAttribute("name");

        $lc_name = strtolower($name);

        $this->open_div("#tokendef-$lc_name");

        HtmlHelper::tokenHeader($this, "tokendef", $name);

        /* Inserts HTML rule description */
        $this->open_table(".rule");
        $this->open_tr();
        $this->compact_td("<code>$name</code>", ".name");
        $this->compact_td("<code>" . self::ASSIGN . "</code>", ".assign");
        $this->compact_td("<code>$childText</code>", ".def");
        $this->close_tr();
        $this->close_table();

        if ($node->hasAttribute("comment")) {
            $this->compact_p(ucfirst($node->getAttribute('comment')));
        } // endif

        $this->close_div();

    }

    public function visitRepeat(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $min_repeat = $node->getAttribute("min");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}{ $childText }" . (($min_repeat == 0) ? "*" : "+"));
    }

    public function visitGroup(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}( $childText )");
    }

    public function visitOption(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}[ $childText ]");
    }

    public function visitChoice(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        if ($node->parentNode->tagName == Type::RULE)
            $childText = implode("\n| ", $chunks);
        else
            $childText = implode(" | ", $chunks);

        $this->sendToParent($childText);
    }

    public function visitIdentifier(DOMElement $node)
    {
        $text = $node->getAttribute("value");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}<a href=\"#$text\">$text</a>");
    }

    public function visitTokenId(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        $lc_text = strtolower($text);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}<a href=\"#tokendef-$lc_text\">$text</a>");
    }

    public function visitUserdef(DOMElement $node)
    {
        $text = $node->getAttribute("value");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}<span class=\"userfer\">&lt;{$text}&gt;</span>");
    }

    public function visitTerminal(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z0..9'") == "") {
            $this->sendToParent("<span class=\"terminal\">\"" . htmlspecialchars($text) . "\"</span>");
        } else {
            $this->sendToParent("<span class=\"terminal\">'" . htmlspecialchars($text) . "'</span>");
        }
    }

    public function visitRegexp(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        $this->sendToParent("<span class=\"regexp\">/" . htmlspecialchars($text) . "/</span>");
    }

    public function visitNone(DOMElement $node)
    {
        $this->sendToParent("<span class=\"null\">" . htmlspecialchars("<null>") . "</span>");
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
            $factorname = "<span class=\"factor-name\">" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}$childText");
    }

}
