<?php

namespace IGrammar\Lang\php;

require_once "code-helpers.php";

use DOMDocument;
use DOMElement;

use IGrammar\EBNF\Type;
use IGrammar\DOM\DOMVisitor;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpMethod;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class ParserGrammar
{

    const RULE_COLS = 80;
    const MIN_LENGTH = 20;

    /** @var DOMDocument $dom */
    private $dom; /* Original DOM */
    /** @var DOMVisitor $process */
    private $process;
    private $text = "";
    private $parentStack = array();
    private $symbols = array();

    private $methods;

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->symbols = load_config("symbols");
    }

    private function append($str)
    {
        $this->text .= $str;
    }

    private function addCode($str)
    {
        $this->text .= php_code($str);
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
        if ($node->hasChildNodes()) {
            array_push($this->parentStack, array());
        }
    }

    public function process()
    {
        $this->methods = CodeFactory::create("text-block");

        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor
    }

    public function getParser()
    {
        return $this->text;
    }

    public function addMethods(TextBlock $place) {
        $place->addCommentLineSep("PARSER RULES", 40);
        $place->appendContents($this->methods);
    }

    public function defaultVisit(DOMElement $node)
    {
        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            $childText = implode(" ", $chunks);
        } else {
            $childText = $node->getAttribute("value");
        } //endif

        $factorName = "";
        if ($node->hasAttribute("name"))
            $factorName = $node->getAttribute("name") . "=";

        $this->sendToParent("{$factorName}$childText");
    }

    public function visitRule(DOMElement $node)
    {
        $ruleName = $node->getAttribute("name");

        $functionName = "parse" . rule_to_string($ruleName);

        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = "\n" . rtrim($childText);
        $childText = str_replace("\n", "\n    ", $childText);

        $name = $node->getAttribute("name");

        $text = "@rule:\n{$name} " . $this->symbols["ASSIGN"] . "$childText .";
        $this->append(php_comment($text));

        $this->addCode("public function $functionName () {");
        $this->addCode("\$stream = \$this->getStream();");
        $this->addCode("}");
        $this->addCode("");

        $this->methods->addCommentBlock($text);
        /** @var PhpMethod $method */
        $method = $this->methods->addMethod($functionName);
        $method->setVisibility("public");
        $method->addText("\$stream = \$this->getStream();");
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
            }

            $childText = rtrim($childText);
        } else {
            $childText = $node->getAttribute("value");
        }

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
        }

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

}
