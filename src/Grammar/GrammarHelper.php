<?php


namespace IGrammar\Grammar;

use IGrammar\EBNF\Type;
use ItiCps\Support\Facades\Log;
use DOMDocument;
use DOMElement;

class GrammarHelper
{
    private $rules = [];

    private $processedRules = [];

    /**
     * GrammarHelper constructor.
     */
    public function __construct(DOMDocument $dom)
    {
        $rules = $dom->getElementsByTagName(Type::RULE);

        foreach ($rules as $rule) {
            $ruleName = $rule->getAttribute("name");
            $this->rules[$ruleName] = $rule;
        } // endfor
    }

    public function clearProcessedRules()
    {
        $this->processedRules = [];
    }

    public function findFirstLeaf(DOMElement $node): ?SyntaxItem
    {
        $name = ($node->getAttribute("name")) ?: "'" . $node->getAttribute("value") . "'";
        $name = (trim($name, "'")) ? $name : "<" . $node->getAttribute("nodeId") . ">";
        Log::debug("{$node->tagName} : {$name}");
        Log::incTab();

        $method = "findFirstLeaf" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            $value = $this->$method($node);
            Log::decTab();
            return $value;
        } else {
            Log::critical("Method '$method' not defined");
        }

        Log::decTab();

        return null;
    }

    public function findFirstLeafRule(DOMElement $node): SyntaxItem
    {
        $ruleName = $node->getAttribute("name");

        if (isset($this->processedRules[$ruleName])) {
            $value = $this->processedRules[$ruleName];
        } else {
            // To avoid recurssion problems
            $value = new SyntaxItem();
            $value->setIncomplete(true);
            $this->processedRules[$ruleName] = $value;

            try {
                $value = $this->findFirstLeaf($node->firstChild);
                $this->processedRules[$ruleName] = $value;
            } catch (\Exception $exception) {
                Log::critical("In rule '{$ruleName}'\n\t" . $exception->getMessage());
            }
        }

        return $value;
    }

    public function findFirstLeafGroup(DOMElement $node): SyntaxItem
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafSequence(DOMElement $node): SyntaxItem
    {
        $list = new SyntaxItem();

        foreach ($node->childNodes as $child) {
            $childList = $this->findFirstLeaf($child);
            if ($childList->isIncomplete())
                break;

            $list->appendTree($childList);

            if ($childList->isTerminal()) {
                $list->setTerminal(true);
                break;
            }
        }

        return $list;
    }

    public function findFirstLeafRepeat(DOMElement $node): SyntaxItem
    {
        $min_repeat = $node->getAttribute("min");

        $list = $this->findFirstLeaf($node->firstChild);

        if ($min_repeat == 0) {
            $list->setOptional(true);
        }

        return $list;
    }

    public function findFirstLeafOption(DOMElement $node): SyntaxItem
    {
        $list = $this->findFirstLeaf($node->firstChild);
        $list->setOptional(true);

        return $list;
    }

    public function findFirstLeafChoice(DOMElement $node): SyntaxItem
    {
        $list = new SyntaxItem();
        foreach ($node->childNodes as $child) {
            $childList = $this->findFirstLeaf($child);
            $childList->setReferenceNode($child);

            if ($childList->isOptional()) {
                Log::critical("Optional choices are not supported yet");
            }
            $list->mergeTree($childList);
        }

        $list->setTerminal(true);

        return $list;
    }

    public function findFirstLeafIdentifier(DOMElement $node): SyntaxItem
    {
        $value = $node->getAttribute("value");
        $rule = $this->rules[$value];

        return $this->findFirstLeaf($rule);
    }

    public function findFirstLeafTokenid(DOMElement $node): SyntaxItem
    {
        $token = $node->getAttribute("value");

        $list = new SyntaxItem();
        $list->addToken($node, $token);

        return $list;
    }

    public function findFirstLeafTerminal(DOMElement $node): SyntaxItem
    {
        $value = $node->getAttribute("value");
        if (trim($value, "A..Za..z0..9_") == "") {
            $token = "IDENT";
        } else {
            $token = "SYMBOL";
        }

        $list = new SyntaxItem();
        $list->addToken($node, $token, $value);

        return $list;
    }

}