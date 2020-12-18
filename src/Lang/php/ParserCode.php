<?php

namespace IGrammar\Lang\php;

require_once "code-helpers.php";

use DOMDocument;
use DOMElement;

use IGrammar\EBNF\Type;
use IGrammar\Grammar\CheckToken;
use IGrammar\Grammar\CheckTree;
use IGrammar\Grammar\CheckValue;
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

    public function addMethods(TextBlock $place)
    {
        $place->addCommentLineSep("PARSER RULES", 40);
        $place->appendContents($this->methods);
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
        $token = $checkList->getTokens()[0];
        if ($min_repeat == 0) {
            $consumeTerminal = !$checkList->hasMultipleChildren() && $token->isTerminal()
                && !$this->isFirstChildIdentifier($node);

            $condition = $this->getCondition($checkList, false, $consumeTerminal);;

            $repeatCode = $code->addWhile($condition);
        } else {
            $consumeTerminal = false;
            $condition = $this->getCondition($checkList, false, $consumeTerminal);;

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

        /** @var CheckToken $token */
        $token = $checkList->getTokens()[0];
        $consumeTerminal = !$checkList->hasMultipleChildren() && $token->isTerminal()
            && !$this->isFirstChildIdentifier($node);

        $condition = $this->getCondition($checkList, false, $consumeTerminal);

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
        $childList = $this->helper->findFirstLeaf($node);

        if ($childList->hasMultipleChildren()) {
            $code = $this->codeChoicelist($childList);
        } else {
            /** @var CheckToken $token */
            $token = $childList->getTokens()[0];

            $code = $this->codeChoiceToken($token);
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

    private function codeChoiceToken(CheckToken $token)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        if ($token->isTerminal()) {
            $consumeTerminal = $token->isTerminal();
            $convert = true;
            $tokenType = $token->getToken();

            $values = [];
            foreach ($token->getValues() as $value) {
                $element = $value->getValue();
                $values[] = $element;
                $referenceNode = $value->getReferenceNode();
                if ($this->isFirstChildIdentifier($referenceNode)) {
                    $consumeTerminal = false;
                }
                $childNodes[] = $referenceNode;
            }

            $switchCondition = $this->getTokenCondition($token, 0, false, $consumeTerminal, "expect");

            if (count($values) > 1) {
                $switchCondition .= "->value";
                $switchCode = $code->addSwitch($switchCondition);
            } else {
                $switchCode = $code->addIf($switchCondition);
            }
        } else {
            $code->addCommentLineSep("CHOICE WITH NON TERMINAL NOT IMPLEMENTED YET");
            $switchCode = $code->addSwitch("/* NOT IMPLEMENTED */");

            $childNodes = [];
            $values = [];

            $convert = false;
            $consumeTerminal = false;

            /*
            $ifCondition = $this->getCondition($childList, false);

            $elseCode = CodeFactory::create("text-block");
            $elseCheck = $this->getCondition($childList, true);
            $elseCode->addText("$elseCheck;");

            $index = 0;
            $look = "->current()";
            $switchCondition = "\$value";
            foreach ($childList->getTokens() as $token) {
                if ($token->isTerminal()) {
                    if ($token->hasMultipleTokens()) {
                        $field = "type";
                        $convert = true;
                        $tokenType = "TOKEN";
                        $values = $token->getTokens();
                    } else {
                        $field = "value";
                        $convert = true;
                        $tokenType = $token->getToken();
                        $values = $token->getValues();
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
            */

        }
        switch (count($childNodes)) {
            case 0:
                break;
            case 1:
                $childCode = $this->processNode($childNodes[0], $consumeTerminal);
                $switchCode->appendContents($childCode);
                break;
            default:
                $i = 0;
                foreach ($childNodes as $childNode) {
                    $value = (isset($values) && count($values) > 0) ? $values[$i] : "'value_{$i}'";
                    if ($convert) {
                        $value = $this->convertValue($tokenType, $value);
                    }
                    $i++;

                    $case = $switchCode->addCase($value);

                    $childCode = $this->processNode($childNode, $consumeTerminal);
                    $case->appendContents($childCode);
                }
        }

        return $code;
    }

    private function codeChoiceList(CheckTree $childList)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $consumeTerminal = false;
        $switchCondition = $this->getCondition($childList, false, $consumeTerminal);
        $switchCondition .= "->type";

        $convert = true;
        $values = [];
        $tokenType = "TOKEN";

        $switchCode = $code->addSwitch($switchCondition);
        foreach ($childList->getTokens() as $token) {
            $element = $token->getToken();
            $value = $this->convertValue($tokenType, $element);

            $case = $switchCode->addCase($value);

            $childCode = $this->codeChoiceToken($token);
            $case->appendContents($childCode);
        }

        Log::warning("Not fully implemented yet");

        return $code;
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

    private function getCondition(CheckTree $checkList, $expect = false, $consumeIfTerminal = false, $testMethod = "check")
    {
        return $this->getListCondition($checkList, 0, $expect, $consumeIfTerminal, $testMethod);
    }

    private function getListCondition(CheckTree $checkList, $index, $expect = false, $consumeIfTerminal = false, $testMethod = "check")
    {
        if ($checkList->hasMultipleChildren()) {
            $condition = $this->getMultipleTokenCondition($checkList, $index, $expect);
        } else {
            /** @var CheckToken $token */
            $token = $checkList->getTokens()[0];
            $condition = $this->getTokenCondition($token, $index, $expect, $consumeIfTerminal, $testMethod);
        }

        return $condition;
    }

    private function getMultipleTokenCondition(CheckTree $list, $index = 0, $expect = false): string
    {
        $test = ($expect) ? "expect" : "test";

        $params = $this->getListTestParams($list);
        if ($index == 0) {
            $condition = "\$stream->{$test}({$params})";
        } else {
            if (!$expect) {
                $condition = "\$stream->{$test}({$params}, $index)";
            } else {
                $condition = "\$stream->{$test}({$params})";
            }
        }

        return $condition;
    }

    private function getTokenCondition(
        CheckToken $token, $index = 0, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
    {
        $test = ($expect) ? "expect" : "test";

        $params = $this->getTokenTestParams($token);
        if ($index == 0) {
            if ($consumeIfTerminal && $token->isTerminal()) {
                $condition = "\$stream->{$testMethod}({$params})";
            } else {
                $condition = "\$stream->{$test}({$params})";
            }
        } else {
            if (!$expect) {
                $condition = "\$stream->{$test}({$params}, $index)";
            } else {
                $condition = "\$stream->{$test}({$params})";
            }
        }

        if (!$token->isTerminal() && !$token->hasMultipleValues()) {
            // Terminal tokens has only one value
            $list = $token->getValues()[0]->getChildren();
            if ($list->childrenSize() > 0) {
                $sep = (!$expect) ? " && " : ";\n";
                $condition .= $sep . $this->getListCondition($list, $index + 1, $expect, $consumeIfTerminal, $testMethod);
            }
        }

        return $condition;
    }

    private function getListTestParams(CheckTree $list)
    {
        if ($list->hasMultipleChildren()) {
            $text = "[" . $this->getListOfTokens($list->getTokens()) . "]";
        } else {
            /** @var CheckToken $token */
            $token = $list->getTokens()[0];
            $text = $this->getTokenTestParams($token);
        }

        return $text;
    }

    private function getTokenTestParams(CheckToken $token)
    {
        $text = $this->convertValue("TOKEN", $token->getToken());

        if ($token->hasMultipleValues()) {
            $text .= ", [" . $this->getListOfValues($token->getToken(), $token->getValues()) . "]";
        } else {
            /** @var CheckValue $value */
            $value = $token->getValues()[0];
            if (!$value->isNull()) {
                $text .= ", " . $this->convertValue($token->getToken(), $value->getValue());
            }
        }

        return $text;
    }

    private function isFirstChildIdentifier(DOMElement $node, $debug = false): bool
    {
        if (in_array($node->nodeName, ["identifier", "terminal", "tokenid"])) {
            if ($debug) Log::debug("Final: {$node->nodeName}");
            return ($node->nodeName == "identifier");
        } else {
            if ($debug) Log::debug("Node: {$node->nodeName}");
            if ($debug) Log::incTab();
            $value = $this->isFirstChildIdentifier($node->firstChild);
            if ($debug) Log::decTab();
            return $value;
        }
    }

    private function findFirstTerminalChild(DOMElement $node)
    {
        if (in_array($node->nodeName, ["identifier", "terminal", "tokenid"])) {
            return $node;
        } else {
            return $this->findFirstTerminalChild($node->firstChild);
        }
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

    private function getListOfValues(string $type, array $values)
    {
        $list = [];
        foreach ($values as $value) {
            /** @var CheckValue $value */
            $list[] = $this->convertValue($type, $value->getValue());
        }

        return implode(", ", $list);
    }

    private function getListOfTokens(array $tokens)
    {
        $list = [];
        foreach ($tokens as $token) {
            /** @var CheckToken $token */
            $list[] = $this->convertValue("TOKEN", $token->getToken());
        }

        return implode(", ", $list);
    }

    private function convertValue(string $type, string $value)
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
