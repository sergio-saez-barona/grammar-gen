<?php

namespace IGrammar\Lang\php;

require_once "code-helpers.php";

use DOMDocument;
use DOMElement;

use IGrammar\EBNF\Type;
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
    /** @var DOMDocument $dom */
    private $dom; /* Original DOM */
    private $methods;
    private $grammar;
    private $debug;

    private $composedRules = [];

    public function __construct(DOMDocument $dom, ParserGrammar $grammar, bool $debug)
    {
        $this->dom = $dom;
        $this->grammar = $grammar;
        $this->helper = new GrammarHelper($dom);
        $this->debug = $debug;
    }

    public function process()
    {
        $this->methods = CodeFactory::create("text-block");

        $this->findInternalNodes();

        $rules = $this->dom->getElementsByTagName(Type::RULE);

        foreach ($rules as $rule) {
            $this->visitRule($rule);
        } // endfor
    }

    private function findInternalNodes()
    {
        $identifiers = $this->dom->getElementsByTagName(Type::IDENTIFIER);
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

    public function addMethods(TextBlock $place)
    {
        $place->addCommentLineSep("PARSER RULES", 40);
        $place->appendContents($this->methods);
    }

    public function processNode(DOMElement $node, ...$args)
    {
        $method = "visit" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            return $this->$method($node, ...$args);
        } else {
            Log::critical("Method " . __CLASS__ . ".{$method} not implemented");
            return null;
        } // endif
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

        if ($this->debug) {
            if (isset($this->composedRules[$ruleName])) {
                $code->addText("Log::debug(\"BEGIN: {$ruleName}\");");
            } else {
                $code->addText("Log::debug(\"RULE: {$ruleName}\");");
            }
            $code->addText("Log::incTab();");
            $code->addEmptyLine();
        }

        $code->addText("\$stream = \$this->getStream();");
        $code->addEmptyLine();

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild);
                $code->appendContents($childCode);
            } else {
                Log::alert("Rule with multiple child nodes");
            }
        } else {
            Log::alert("Rule without child node");
        }

        if ($this->debug) {
            $code->addText("Log::decTab();");
            if (isset($this->composedRules[$ruleName])) {
                $code->addText("Log::debug(\"END: {$ruleName}\");");
            }
        }
    }

    public function visitGroup(DOMElement $node, $consumeIfTerminal = false)
    {
        /** @var TextBlock $groupCode */
        $groupCode = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild, $consumeIfTerminal);
                $groupCode->appendContents($childCode);
            } else {
                Log::alert("Group with multiple child nodes");
            }
        } else {
            Log::alert("Group without child node");
        }

        return $groupCode;
    }

    public function visitSequence(DOMElement $node, $consumeIfTerminal = false)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            $index = 0;
            foreach ($node->childNodes as $childNode) {
                $childCode = $this->processNode($childNode, ($consumeIfTerminal && $index == 0));
                $code->appendContents($childCode);
                $index++;
            }
        } else {
            Log::alert("Sequence without child node");
        }

        return $code;
    }

    public function visitRepeat(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $min_repeat = $node->getAttribute("min");

        $checkList = $this->helper->findFirstLeaf($node->firstChild);
        $item = $checkList->getItems()[0];
        if ($min_repeat == 0) {
            $consumeTerminal = $item->isTerminal() && !$item->hasMultipleTokens() && $this->findFirstTerminalChild($node)->nodeName != "identifier";
            $condition = $this->getCondition($node, $checkList, false, $consumeTerminal);;

            $repeatCode = $code->addWhile($condition);
        } else {
            $consumeTerminal = false;
            $condition = $this->getCondition($node, $checkList, false, $consumeTerminal);;

            $repeatCode = $code->addDo($condition);
        }

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild, $consumeTerminal);
                $repeatCode->appendContents($childCode);
            } else {
                Log::alert("Repeat with multiple child nodes");
            }
        } else {
            Log::alert("Repeat without child node");
        }

        $code->addNewLine();

        return $code;
    }

    public function visitOption(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $checkList = $this->helper->findFirstLeaf($node->firstChild);
        $item = $checkList->getItems()[0];
        $consumeTerminal = $item->isTerminal() && !$item->hasMultipleTokens() && $this->findFirstTerminalChild($node)->nodeName != "identifier"  && !$item->hasMultipleValues();
        $condition = $this->getCondition($node, $checkList, false, $consumeTerminal);

        $optionCode = $code->addIf($condition);

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild, $consumeTerminal);
                $optionCode->appendContents($childCode);
            } else {
                Log::alert("Option with multiple child nodes");
            }
        } else {
            Log::alert("Option without child node");
        }

        $code->addNewLine();

        return $code;
    }

    public function visitChoice(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $childList = $this->helper->findFirstLeaf($node);

        $item = $childList->getItems()[0];
        $consumeTerminal = $item->isTerminal() && !$item->hasMultipleTokens() && $this->findFirstTerminalChild($node)->nodeName != "identifier";

        if ($consumeTerminal && $node->hasChildNodes()) {
            foreach ($node->childNodes as $childNode) {
                if ($childNode->nodeName == "identifier") {
                    $consumeTerminal = false;
                }
            }
        }

        $convert = false;

        if ($consumeTerminal) {
            $item = $childList->getItems()[0];

            $switchCondition = $this->getCondition($node, $childList, false, true, "expect");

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

            $switchCondition .= "->{$field}";

            $switchCode = $code->addSwitch($switchCondition);

        } else {
            $ifCondition = $this->getCondition($node, $childList, false);

            $elseCode = CodeFactory::create("text-block");
            $elseCheck = $this->getCondition($node, $childList, true);
            $elseCode->addText("$elseCheck;");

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

            $ifCode = $code->addIf($ifCondition, true);
            $ifCode->at("else")->appendContents($elseCode);

            $switchCode = $ifCode->addSwitch($switchCondition);
        }

        $i = 0;
        if ($node->hasChildNodes()) {
            foreach ($node->childNodes as $childNode) {
                $value = isset($values) ? $values[$i] : "'value_{$i}'";
                if ($convert) {
                    $value = $this->convertValue($token, $value);
                }
                $i++;

                $case = $switchCode->addCase($value);

                $childCode = $this->processNode($childNode, $consumeTerminal);
                $case->appendContents($childCode);
            }
        } else {
            Log::alert("Choice without child node");
        }

        return $code;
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

        return $code;
    }

    public function visitTokenid(DOMElement $node, $consumeIfTerminal = false)
    {
        $nameCode = $this->getNameCode($node);

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $token = $node->getAttribute("value");

        if (!$consumeIfTerminal) {
            $code->addText("{$nameCode}\$stream->expect(Token::{$token})->value;");
        }
        $code->addEmptyLine();

        return $code;
    }

    public function visitTerminal(DOMElement $node, $consumeIfTerminal = false)
    {
        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $nameCode = $this->getNameCode($node);

        if (!$consumeIfTerminal) {
            $text = $node->getAttribute("value");
            if (trim($text, "A..Za..z0..9_") == "") {
                $code->addText("{$nameCode}\$stream->expect(Token::IDENT, " . $this->identToKeyword($text) . ");");
            } else {
                $code->addText("{$nameCode}\$stream->expect(Token::SYMBOL, '{$text}');");
            }
        }
        $code->addEmptyLine();

        return $code;
    }

    public function visitUserdef(DOMElement $node)
    {
        $nameCode = $this->getNameCode($node);

        $text = trim($node->getAttribute("value"), " ");

        return new TextBlock();
    }

    private function findFirstTerminalChild(DOMElement $node) {
        if (in_array($node->nodeName, ["identifier", "terminal", "tokenid"])) {
            return $node;
        } else {
            return $this->findFirstTerminalChild($node->firstChild);
        }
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

    private function getListOfTokens($types)
    {
        return $this->getListOfValues("TOKEN", $types);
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
            $text = "[" . $this->getListOfTokens($item->getTokens()) . "]";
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

    private function getCondition(DOMElement $node, CheckList $checkList, $expect = false, $consumeIfTerminal = false, $testMethod = "check")
    {
        $test = ($expect) ? "expect" : "test";

        $condition = "";
        $items = $checkList->getItems();
        $index = 0;
        do {
            $item = array_shift($items);

            $params = $this->getTestParams($item);
            if ($index == 0) {
                if ($consumeIfTerminal && $item->isTerminal()) {
                    $condition .= "\$stream->{$testMethod}({$params})";
                } else {
                    $condition .= "\$stream->{$test}({$params})";
                }
            } else {
                if (!$expect) {
                    $condition .= " && \$stream->{$test}({$params}, $index)";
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

    private function getNameCode(DOMElement $node)
    {
        $codeText = "";
        if ($node->hasAttribute("name"))
            $codeText = "\$" . $node->getAttribute("name") . " = ";

        return $codeText;
    }


}
