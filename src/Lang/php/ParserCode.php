<?php

namespace IGrammar\Lang\php;

require_once "code-helpers.php";

use DOMDocument;
use DOMElement;

use IGrammar\EBNF\Type;
use IGrammar\DOM\DOMVisitor;
use IGrammar\Grammar\CheckItem;
use IGrammar\Grammar\CheckList;
use IGrammar\Grammar\GrammarHelper;
use ItiCps\Code\C\CSwitch;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Support\Facades\Log;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class ParserCode
{

    const RULE_COLS = 80;
    const MIN_LENGTH = 20;

    /** @var DOMDocument $dom */
    private $dom; /* Original DOM */
    /** @var DOMVisitor $process */
    private $process;
    private $text = "";
    private $parentStack = array();

    private $methods;
    private $grammar;

    public function __construct(DOMDocument $dom, ParserGrammar $grammar)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->grammar = $grammar;
        $this->helper = new GrammarHelper($dom);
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

    public function addMethods(TextBlock $place)
    {
        $place->addCommentLineSep("PARSER RULES", 40);
        $place->appendContents($this->methods);
    }

    private function getNameCode(DOMElement $node)
    {
        $codeText = "";
        if ($node->hasAttribute("name"))
            $codeText = "\$" . $node->getAttribute("name") . " = ";

        return $codeText;
    }

    public function defaultVisit(DOMElement $node)
    {
        Log::error("Default: " . $node->nodeName . " " . $node->getAttribute("value"));
    }

    public function visitRule(DOMElement $node)
    {
        $ruleName = $node->getAttribute("name");

        $functionName = "parse" . rule_to_string($ruleName);

        $text = "@rule:\n" . $this->grammar->getRuleText($ruleName);

        $this->methods->addCommentBlock($text);
        /** @var PhpMethod $code */
        $code = $this->methods->addMethod($functionName);
        $code->setVisibility("public");
        $code->addText("\$stream = \$this->getStream();");
        $code->addEmptyLine();

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            if (count($chunks) == 1) {
                $code->appendContents($chunks[0]);
            } else {
                Log::alert("Rule with multiple child nodes");
            }
        } else {
            Log::alert("Rule without child node");
        }
    }

    public function visitSequence(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $childCode = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            foreach ($chunks as $block) {
                $childCode->appendContents($block);
            }
        } else {
            Log::alert("Sequence without child nodes");
        }

        $this->sendToParent($childCode);
    }

    public function visitRepeat(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $min_repeat = $node->getAttribute("min");

        $checkList = $this->helper->findFirstLeaf($node->firstChild);
        $condition = $this->getCondition($node, $checkList);;

        if ($min_repeat == 0) {
            $repeatCode = $code->addWhile($condition);
        } else {
            $repeatCode = $code->addDo($condition);
        }

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            if (count($chunks) == 1) {
                $repeatCode->appendContents($chunks[0]);
            } else {
                Log::alert("Repeat with multiple child nodes");
            }
        } else {
            Log::alert("Repeat without child node");
        }

        $code->addNewLine();

        $nameCode = $this->getNameCode($node);

        $this->sendToParent($code);
    }

    public function visitGroup(DOMElement $node)
    {
        /** @var TextBlock $groupCode */
        $groupCode = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            if (count($chunks) == 1) {
                $groupCode->appendContents($chunks[0]);
            } else {
                Log::alert("Group with multiple child nodes");
            }
        } else {
            Log::alert("Group without child node");
        }


        $nameCode = $this->getNameCode($node);

        $this->sendToParent($groupCode);
    }

    public function visitOption(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $checkList = $this->helper->findFirstLeaf($node->firstChild);
        $condition = $this->getCondition($node, $checkList);;

        // Log::info("IF (" . $this->findNamedNode($node)->getAttribute("name") . "): " . $condition);

        $optionCode = $code->addIf($condition);

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            if (count($chunks) == 1) {
                $optionCode->appendContents($chunks[0]);
            } else {
                Log::alert("Option with multiple child nodes");
            }
        } else {
            Log::alert("Option without child node");
        }

        $nameCode = $this->getNameCode($node);

        $code->addNewLine();

        $this->sendToParent($code);
    }

    public function visitChoice(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $childList = $this->helper->findFirstLeaf($node);

        $ifCondition = $this->getCondition($node, $childList);

        $elseCode = CodeFactory::create("text-block");
        $elseCheck = $this->getCondition($node, $childList, true);
        $elseCode->addText("$elseCheck;");

        $convert = false;

        $index = 0;
        $look = "->current()";
        $switchCondition = "\$value";
        foreach ($childList->getItems() as $item) {
            if ($item->isTerminal()) {
                if ($item->hasMultipleTokens()) {
                    $field = "type";
                    $convert = true;
                    $token = "TOKEN";
                    $values = $item->getTokens();
                } else {
                    $field = "value";
                    $convert = true;
                    $token = $item->getToken();
                    $values = $item->getValues();
                }

                $switchCondition = "\$stream{$look}->{$field}";
                break;
            }
            $index++;
            $look = "->look({$index})";
        }

        // Log::info("SWICTH (" . $this->findNamedNode($node)->getAttribute("name") . "): " . $ifCondition);

        $ifCode = $code->addIf($ifCondition, true);
        $ifCode->at("else")->appendContents($elseCode);

        $switchCode = $ifCode->addSwitch($switchCondition);

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            $i = 0;
            foreach ($chunks as $block) {
                $value = isset($values) ? $values[$i] : "'value_{$i}'";
                if ($convert) {
                    $value = $this->convertValue($token, $value);
                }
                $i++;

                $case = $switchCode->addCase($value);
                $case->appendContents($block);
            }
        } else {
            Log::alert("Choice without child nodes");
        }

        $this->sendToParent($code);
    }

    public function visitIdentifier(DOMElement $node)
    {
        $nameCode = $this->getNameCode($node);

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $ruleName = $node->getAttribute("value");
        $functionName = "parse" . rule_to_string($ruleName);

        $code->addText("{$nameCode}\$this->{$functionName}();");
        $code->addEmptyLine();

        $this->sendToParent($code);
    }

    public function visitTokenid(DOMElement $node)
    {
        $nameCode = $this->getNameCode($node);

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $token = $node->getAttribute("value");

        $code->addText("{$nameCode}\$stream->expect(Token::{$token})->value;");
        $code->addEmptyLine();

        $this->sendToParent($code);
    }

    public function visitTerminal(DOMElement $node)
    {
        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $nameCode = $this->getNameCode($node);

        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z0..9_") == "") {
            $code->addText("{$nameCode}\$stream->expect(Token::IDENT, " . $this->identToKeyword($text) . ");");
        } else {
            $code->addText("{$nameCode}\$stream->expect(Token::SYMBOL, '{$text}');");
        }
        $code->addEmptyLine();

        $this->sendToParent($code);
    }

    public function visitUserdef(DOMElement $node)
    {
        $nameCode = $this->getNameCode($node);

        $text = trim($node->getAttribute("value"), " ");

        $this->sendToParent("{$nameCode}< $text >");
    }

    private function convertValue($type, $value)
    {
        switch ($type) {
            case "IDENT":
                return $this->identToKeyword($value);
            case "SYMBOL":
                return "'{$value}'";
            case "TOKEN":
                return "Token::{$value}";
            default:
                return $value;
        }
    }

    private function getListOfValues($type, $values)
    {
        $list = [];
        foreach ($values as $token) {
            $list[] = $this->convertValue($type, $token);
        }

        return implode(", ", $list);
    }

    private function getListOfTypes($types)
    {
        $this->getListOfValues("TOKEN", $types);
    }

    private function findParentRule(DOMElement $node)
    {
        if ($node->nodeName == "rule") return $node;

        return $this->findParentRule($node->parentNode);
    }

    private function findNamedNode(DOMElement $node)
    {
        if ($node->hasAttribute("name")) return $node;

        return $this->findNamedNode($node->parentNode);
    }

    private function getTestParams(CheckItem $item)
    {
        $text = "";
        if (!$item->isValid()) {
            return "/* NOT VALID */";
        }


        if ($item->hasMultipleTokens()) {
            $text = "[" . $this->getListOfTypes($item->getTokens()) . "]";
        } else {
            $token = $item->getToken();
            $text = "Token::{$token}, ";

            if ($item->hasMultipleValues()) {
                $text .= "[" . $this->getListOfValues($token, $item->getValues()) . "]";
            } else {
                $value = $item->getValue();
                if (!is_null($value)) {
                    $text .= $this->convertValue($token, $value);
                } else {
                    $text = "Token::{$token}";
                }
            }
        }

        return $text;
    }

    private function getCondition(DOMElement $node, CheckList $checkList, $expect = false)
    {
        $test = ($expect) ? "expect" : "test";

        $condition = "";
        $items = $checkList->getItems();
        $index = 0;
        do {
            $item = array_shift($items);

            $params = $this->getTestParams($item);
            if ($index == 0) {
                $condition .= "\$stream->{$test}({$params})";
            } else {
                if (!$expect) {
                    $condition .= " && \$stream->look({$index})->{$test}({$params})";
                } else {
                    $condition .= ";\n\$stream->{$test}({$params})";
                }
            }

            $index++;
        } while (!$item->isTerminal() && count($items) > 0);

        return $condition;

    }

    private function identToKeyword($ident)
    {
        return "Keywords::K_" . strtoupper(trim($ident, '"'));
    }


}
