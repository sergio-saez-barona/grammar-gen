<?php


namespace IGrammar\Grammar;

use IGrammar\EBNF\Type;
use ItiCps\Support\Facades\Log;
use DOMDocument;
use DOMElement;

class GrammarHelper
{
    private $rules = [];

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

    public function findFirstLeaf(DOMElement $node): ?CheckTree
    {
        $method = "findFirstLeaf" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            return $this->$method($node);
        } else {
            Log::critical("Method '$method' not defined");
        }

        return null;
    }

    public function findFirstLeafRule(DOMElement $node): CheckTree
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafGroup(DOMElement $node): CheckTree
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafSequence(DOMElement $node): CheckTree
    {
        $list = new CheckTree();

        foreach ($node->childNodes as $child) {
            $childList = $this->findFirstLeaf($child);
            $list->appendTree($childList);

            if ($childList->isTerminal()) {
                $list->setTerminal(true);
                break;
            }
        }

        return $list;
    }

    public function findFirstLeafRepeat(DOMElement $node): CheckTree
    {
        $min_repeat = $node->getAttribute("min");

        $list = $this->findFirstLeaf($node->firstChild);

        if ($min_repeat == 0) {
            $list->setOptional(true);
        }

        return $list;
    }

    public function findFirstLeafOption(DOMElement $node): CheckTree
    {
        $list = $this->findFirstLeaf($node->firstChild);
        $list->setOptional(true);

        return $list;
    }

    public function findFirstLeafChoice(DOMElement $node): CheckTree
    {
        $list = new CheckTree();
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

    public function findFirstLeafIdentifier(DOMElement $node): CheckTree
    {
        $value = $node->getAttribute("value");
        $rule = $this->rules[$value];

        return $this->findFirstLeafRule($rule);
    }

    public function findFirstLeafTokenid(DOMElement $node): CheckTree
    {
        $token = $node->getAttribute("value");

        $list = new CheckTree();
        $list->addToken($node, $token);

        return $list;
    }

    public function findFirstLeafTerminal(DOMElement $node): CheckTree
    {
        $value = $node->getAttribute("value");
        if (trim($value, "A..Za..z0..9_") == "") {
            $token = "IDENT";
        } else {
            $token = "SYMBOL";
        }

        $list = new CheckTree();
        $list->addToken($node, $token, $value);

        return $list;
    }

}