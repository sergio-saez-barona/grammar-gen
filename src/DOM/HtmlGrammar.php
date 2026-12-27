<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\DOM;

use \DOMDocument;
use \DOMElement;
use \DOMXPath;

use Ssaezba\GrammarGen\Input\Type;
use Ssaezba\GrammarGen\Support\HtmlHelper;
use Ssaezba\GrammarGen\Support\Tags;
use Ssaezba\AppSupport\Support\Facades\Log;


/**
 * Converts a DOM EBNF grammar into HTML report
 */
class HtmlGrammar
{
    const DEFAULT_TITLE = "EBNF grammar railroad";
    const ASSIGN = "::=";

    private $dom; /* Original DOM */
    private $process; /* DOMVisitor */
    private $svg; /* SVG generator */
    private $tags;
    private $markdown = false;

    private $text = "";
    private $parentStack = array();
    private $imageDir = "images"; /* Directory of the Markdown images, next to the output file */

    public function __construct(DOMDocument $dom, $markdown = false, $link = "")
    {
        $this->dom = $dom;
        $this->markdown = $markdown;
        if ($link !== "") {
            $this->imageDir = dirname($link) . "/images";
        }
        $this->process = new DOMVisitor($this);
        $this->svg = new SVGGrammar();
        $this->tags = Tags::getInstance();
    }

    private function append($str)
    {
        $this->text .= $str;
    }

    private function sendToParent($text)
    {
        if (count($this->parentStack) == 0) {
            ob_clean();
            trigger_error("Empty parentStack.\n", E_USER_NOTICE);
            debug_print_backtrace();
            exit(1);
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
        $t = $this->tags;

        $this->append($this->dom->firstChild->getAttribute("type") . " ");

        if ($this->dom->firstChild->hasAttribute("title")) {
            $title = $this->dom->firstChild->getAttribute("title");
        } else {
            $title = self::DEFAULT_TITLE;
        } // endif

        ob_start();
        if (!$inline && !$this->markdown) {
            HtmlHelper::header($title);
        }

        if ($this->markdown) {
            echo "\n# {$title}\n";
            echo "\n[[_TOC_]]\n";
        } else {
            $t->compact_h1($title);
        }

        if ($this->markdown) {
            echo "\n## Rule definitions\n";
        } else {
            $t->compact_h2("Rule definitions");
        }

        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor

        if ($this->markdown) {
            echo "\n## TokenId definitions\n";
        } else {
            $t->compact_h2("TokenId definitions");
        }

        $tokendefs = $this->dom->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->process->visit($tokendef);
        } // endfor

        if (!$inline && !$this->markdown) {
            HtmlHelper::footer($title);
        }

        return ob_get_clean();
    }

    /**
     * Renders the HTML of a node: rule or tokendef
     */
    public function getNodeId($nodeId)
    {
        $t = $this->tags;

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
        $t = $this->tags;

        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n|", "</code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code>", $childText);
        $name = $node->getAttribute("name");

        $t->open_div("#rule-$name .rule-box");

        if ($this->markdown) {
            echo "\n### {$name}\n";
        } else {
            HtmlHelper::tokenHeader($t, "rule", $name, false);
        }

        /* Insert SVG raildroad for this rule */
        $t->open_div(".railroad");
        if ($this->markdown) {
            if (!is_dir($this->imageDir)) {
                mkdir($this->imageDir, 0777, true);
                Log::info("Directory '{$this->imageDir}' has been created");
            }
            $filename = "{$this->imageDir}/{$name}.svg";
            $svgText = $this->svg->render($node, $node->getAttribute("name"), true, false);
            file_put_contents($filename, $svgText);
            Log::info("File '$filename' has been created");
            $t->show("![Rule {$name}](images/{$name}.svg \"Rule {$name}\")");
        } else {
            $t->show($this->svg->render($node, $node->getAttribute("name")));
        }
        $t->close_div();

        /* Inserts HTML rule description */
        $t->open_table(".rule");
        $t->open_tr();
        $t->compact_td("<code>$name</code>", ".name");
        $t->compact_td("<code>" . self::ASSIGN . "</code>", ".assign");
        $t->compact_td("<code>$childText</code>", ".def");
        $t->close_tr();
        $t->close_table();

        if ($node->hasAttribute("comment")) {
            $t->compact_p(ucfirst($node->getAttribute('comment')));
        } // endif

        $t->close_div();

    }

    public function visitTokenDef(DOMElement $node)
    {
        $t = $this->tags;


        $childText = $node->getAttribute("value");
        $name = $node->getAttribute("name");

        $lc_name = strtolower($name);

        $t->open_div("#tokendef-$lc_name .token-box");

        HtmlHelper::tokenHeader($t, "tokendef", $name, false, $this->markdown);

        /* Inserts HTML rule description */
        $t->open_table(".rule");
        $t->open_tr();
        $t->compact_td("<code>$name</code>", ".name");
        $t->compact_td("<code>" . self::ASSIGN . "</code>", ".assign");
        $t->compact_td("<code>$childText</code>", ".def");
        $t->close_tr();
        $t->close_table();

        if ($node->hasAttribute("comment")) {
            $t->compact_p(ucfirst($node->getAttribute('comment')));
        } // endif

        $t->close_div();

    }

    public function visitRepeat(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $min_repeat = $node->getAttribute("min");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}{ $childText }" . (($min_repeat == 0) ? "*" : "+"));
    }

    public function visitGroup(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}( $childText )");
    }

    public function visitOption(DOMElement $node)
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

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
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}<a href='#rule-$text'>$text</a>");
    }

    public function visitTokenId(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        $lc_text = strtolower($text);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}<a href='#tokendef-$lc_text'>$text</a>");
    }

    public function visitUserdef(DOMElement $node)
    {
        $text = $node->getAttribute("value");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}<span class='userfer'>&lt;{$text}&gt;</span>");
    }

    public function visitTerminal(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z0..9'") == "") {
            $this->sendToParent("<span class='terminal'>\"" . htmlspecialchars($text) . "\"</span>");
        } else {
            $this->sendToParent("<span class='terminal'>'" . htmlspecialchars($text) . "'</span>");
        }
    }

    public function visitRegexp(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        $this->sendToParent("<span class='regexp'>/" . htmlspecialchars($text) . "/</span>");
    }

    public function visitNone(DOMElement $node)
    {
        $this->sendToParent("<span class='null'>" . htmlspecialchars("<null>") . "</span>");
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
            $factorname = "<span class='factor-name'>" . $node->getAttribute("name") . "=" . "</span>";

        $this->sendToParent("{$factorname}$childText");
    }

}
