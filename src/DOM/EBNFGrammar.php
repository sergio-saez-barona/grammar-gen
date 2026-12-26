<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\DOM;

use DOMDocument;
use DOMElement;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\GrammarGen\Input\Type;
use Ssaezba\AppSupport\Support\Facades\Log;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class EBNFGrammar
{

    const RULE_COLS = 80;
    const MIN_LENGTH = 20;

    private DOMDocument $dom; /* Original DOM */
    private DOMVisitor $process;
    private array $parentStack = [];
    private array $symbols = [];
    private array $rules = [];

    private bool $color = false;

    private string $errorTokenId = "";

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->symbols = load_config("symbols");
    }

    /**
     * @param bool $color
     */
    public function setColor(bool $color): void
    {
        $this->color = $color;
    }

    /**
     * @param string $errorTokenId
     */
    public function setErrorTokenId(string $errorTokenId): void
    {
        $this->errorTokenId = $errorTokenId;
    }

    public function beforeVisit(DOMElement $node): void
    {
        if ($node->hasChildNodes()) {
            array_push($this->parentStack, []);
        }
    }

    public function getRuleText(string $ruleName)
    {
        if (!isset($this->rules[$ruleName])) {
            Log::critical("ERROR Rule '{$ruleName}' not found");
        }

        return $this->rules[$ruleName];
    }

    public function process(): void
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor
    }

    private function decorate(DOMElement $node, string $text): string
    {
        $nodeId = $node->getAttribute("nodeId");

        if ($this->color && $nodeId == $this->errorTokenId) {
            $begin = Terminal::getColor(Terminal::Red) .
                Terminal::getColor(Terminal::Underline);
            $end = Terminal::getReset();

            $text = "{$begin}{$text}{$end}";
        }

        return $text;
    }

    public function defaultVisit(DOMElement $node): void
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

        $this->sendToParent($node, "{$factorName}$childText");
    }

    public function visitRule(DOMElement $node): void
    {
        $ruleName = $node->getAttribute("name");

        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = "\n" . rtrim($childText);
        $childText = str_replace("\n", "\n    ", $childText);

        $ruleText = $ruleName;
        if ($this->color) {
            $begin = Terminal::getColor(Terminal::Blue) .
                Terminal::getColor(Terminal::Bold);
            $end = Terminal::getReset();

            $ruleText = "{$begin}{$ruleName}{$end}";
        }

        $text = "{$ruleText} " . $this->symbols["ASSIGN"] . "$childText .";

        $this->rules[$ruleName] = $this->decorate($node, $text);
    }

    public function visitSequence(DOMElement $node): void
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
                    $childText .= str_replace("\n", "\n" . $sep, $chunkText);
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

        $this->sendToParent($node, "{$factorname}$childText");
    }

    public function visitRepeat(DOMElement $node): void
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n", "\n  ", $childText);
        $min_repeat = $node->getAttribute("min");

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent($node, "{$factorname}{ $childText }" . (($min_repeat == 0) ? "*" : "+"));
    }

    public function visitGroup(DOMElement $node): void
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n", "\n  ", $childText);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent($node, "{$factorname}( $childText ) ");
    }

    public function visitUserdef(DOMElement $node): void
    {
        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $text = trim($node->getAttribute("value"), " ");

        $this->sendToParent($node, "{$factorname}< $text >");
    }

    public function visitOption(DOMElement $node): void
    {
        $chunks = $this->extractForMe();
        $childText = implode(" ", $chunks);
        $childText = str_replace("\n", "\n  ", $childText);

        $factorname = "";
        if ($node->hasAttribute("name"))
            $factorname = $node->getAttribute("name") . "=";

        $this->sendToParent($node, "{$factorname}[ $childText ]");
    }

    public function visitChoice(DOMElement $node): void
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

        $this->sendToParent($node, $childText);
    }

    public function visitTerminal(DOMElement $node): void
    {
        $text = $node->getAttribute("value");

        if (trim($text, "A..Za..z0..9'") == "") {
            $text= "\"$text\"";
        } else {
            $text= "'$text'";
        }

        if ($this->color) {
            $begin = Terminal::getColor(Terminal::Bold);
            $end = Terminal::getReset();

            $text = "{$begin}{$text}{$end}";
        }

        $this->sendToParent($node, $text);
    }

    private function sendToParent(DOMElement $node, string $str): void
    {
        $str = $this->decorate($node, $str);

        $this->parentStack[count($this->parentStack) - 1][] = $str;
    }

    private function extractForMe()
    {
        return array_pop($this->parentStack);
    }

}
