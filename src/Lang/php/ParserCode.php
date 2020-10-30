<?php

namespace IGrammar\Lang\php;

require_once "code-helpers.php";

use DOMDocument;
use DOMElement;

use IGrammar\EBNF\Type;
use IGrammar\DOM\DOMVisitor;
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

    private $rules = [];

    public function __construct(DOMDocument $dom, ParserGrammar $grammar)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->grammar = $grammar;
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
            $ruleName = $rule->getAttribute("name");
            $this->rules[$ruleName] = $rule;
        } // endfor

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

        list($types, $values, $isFinal) = $this->findFirstLeaf($node->firstChild);
        $params = $this->getTestParams($types, $values);
        $condition = "\$stream->test($params)";

        if ($isFinal === false) {
            $condition .= " /* NOT FINAL */";
        }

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

        list($types, $values, $extra) = $this->findFirstLeaf($node->firstChild);
        $params = $this->getTestParams($types, $values);
        $condition = "\$stream->test($params)";

        if ($extra === false) {
            $condition .= " /* NOT FINAL */";
        } elseif (is_array($extra)) {
            list($types, $values, $isFinal, $count) = $extra;
            if ($isFinal === true) {
                $params = $this->getTestParams($types, $values);
                $condition .= " && \$stream->look($count)->test($params)";
            } else {
                $condition .= " /* UNIMPLEMENTED */";
            }

        }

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

    private function getListOfValues($values)
    {
        return implode(", ", $values);
    }

    private function getListOfTypes($types)
    {
        $list = [];
        foreach ($types as $token) {
            $list[] = "Token::{$token}";
        }

        return implode(", ", $list);
    }

    private function getTestParams($types, $values)
    {
        $text = "";

        if (is_array($types)) {
            $text = "[" . $this->getListOfTypes($types) . "]";
        } elseif (!is_null($types)) {
            if (is_array($values)) {
                $text = "Token::{$types}, [" . $this->getListOfValues($values) . "]";
            } elseif (!is_null($values)) {
                $text = "Token::{$types}, {$values}";
            } else {
                $text = "Token::{$types}";
            }
        } else {
            $text = "/* TBD */";
        }

        return $text;
    }

    public function visitChoice(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        list($types, $values, $extra) = $this->findFirstLeaf($node);

        $switchCondition = "\$value";
        $params = $this->getTestParams($types, $values);
        $ifCondition = "\$stream->test($params)";
        $elseCode = CodeFactory::create("text-block");
        $elseCode->addText("\$stream->expect($params);");

        if (is_array($types)) {
            $caseValues = $types;
            $switchCondition = "\$stream->current()->type";
        } elseif (is_array($values)) {
            $caseValues = $values;
            $switchCondition = "\$stream->current()->value";
        }

        if (is_array($extra)) {
            list($types, $values, $isPossible) = $extra;

            $params = $this->getTestParams($types, $values);
            $ifCondition .= " && \$stream->look(1)->test($params)";
            $elseCode->addText("\$stream->expect($params);");

            if (is_array($types)) {
                $caseValues = $types;
                $switchCondition = "\$stream->look(1)->type";
            } elseif (is_array($values)) {
                $caseValues = $values;
                $switchCondition = "\$stream->look(1)->value";
            }
        }

        Log::info("IF (" . $node->parentNode->getAttribute("name") . "): " . $ifCondition);

        $ifCode = $code->addIf($ifCondition, true);
        $ifCode->at("else")->appendContents($elseCode);

        $switchCode = $ifCode->addSwitch($switchCondition);

        if ($node->hasChildNodes()) {
            $chunks = $this->extractForMe();
            $i = 0;
            foreach ($chunks as $block) {
                $value = isset($caseValues) ? $caseValues[$i] : "'value_{$i}'";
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

    public function findFirstLeaf(DOMElement $node)
    {
        $method = "findFirstLeaf" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            return $this->$method($node);
        } else {
            Log::critical("Method '$method' not defined");
        }

        return null;
    }

    public function findFirstLeafRule(DOMElement $node)
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafGroup(DOMElement $node)
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafSequence(DOMElement $node)
    {
        // TODO Si isFinal es falso hay que construir una lista de opciones

        $index = 0;
        foreach ($node->childNodes as $child) {
            switch ($index) {
                case 0:
                    list($token, $value, $isFinal) = $this->findFirstLeaf($child);
                    $result = [$token, $value, $isFinal];
                    break;
                case 1:
                    list($token, $value, $isFinal) = $this->findFirstLeaf($child);
                    $subResult = [$token, $value, $isFinal, 1];
                    $result[2] = $subResult;
                    break;
            }
            $index++;
        }

        return $result;
    }

    public function findFirstLeafRepeat(DOMElement $node)
    {
        $min_repeat = $node->getAttribute("min");

        list($token, $value, $isFinal) = $this->findFirstLeaf($node->firstChild);

        if ($min_repeat == 0) {
            $isFinal = false;
        }

        return [$token, $value, $isFinal];
    }

    public function findFirstLeafOption(DOMElement $node)
    {
        list($token, $value) = $this->findFirstLeaf($node->firstChild);

        return [$token, $value, false];
    }

    public function findFirstLeafChoice(DOMElement $node)
    {
        $isPossible = true;
        $types = [];
        $tokens = [];
        $values = [];

        list($token) = $this->findFirstLeaf($node->firstChild);

        foreach ($node->childNodes as $child) {
            list($childToken, $childValue, $childIsFinal) = $this->findFirstLeaf($child);
            if ($childToken != $token || $childIsFinal === false) {
                $isPossible = false;
            }

            $tokens[$childToken] = (isset($types[$childToken])) ? $types[$childToken] + 1 : 1;
            $types[] = $childToken;
            $values[] = $childValue;
        }

        if ($isPossible) {
            if (is_null($values[0])) {
                return [$token, null, true];
            } else {
                return [$token, $values, true];
            }
        } else {
            $isPossible = true;
            foreach ($tokens as $token => $count) {
                if ($count > 1) {
                    $isPossible = false;
                    break;
                }
            }

            if ($isPossible) {
                return [$types, null, true];
            }
        }

        return [null, null, false];
    }

    public function findFirstLeafIdentifier(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        $rule = $this->rules[$text];

        return $this->findFirstLeafRule($rule);
    }

    public function findFirstLeafTokenid(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        return [$text, null, true];
    }

    public function findFirstLeafTerminal(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z0..9_") == "") {
            return ["IDENT", $this->identToKeyword($text), true];
        } else {
            return ["SYMBOL", "'{$text}'", true];
        }
    }

    private function identToKeyword($ident)
    {
        return "Keywords::K_" . strtoupper($ident);
    }


}
