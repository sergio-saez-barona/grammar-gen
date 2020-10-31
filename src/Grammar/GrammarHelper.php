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

    public function findFirstLeaf(DOMElement $node): ?CheckList
    {
        $method = "findFirstLeaf" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            return $this->$method($node);
        } else {
            Log::critical("Method '$method' not defined");
        }

        return null;
    }

    public function findFirstLeafRule(DOMElement $node): CheckList
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafGroup(DOMElement $node): CheckList
    {
        return $this->findFirstLeaf($node->firstChild);
    }

    public function findFirstLeafSequence(DOMElement $node): CheckList
    {
        // TODO Si isFinal es falso hay que construir una lista de opciones

        $list = new CheckList();

        foreach ($node->childNodes as $child) {
            $childList = $this->findFirstLeaf($child);
            $list->appendList($childList);
            if (!$childList->isTerminal()) {
                $list->setTerminal(false);
            } elseif ($list->isTerminal()) {
                break;
            }
        }

        return $list;
    }

    public function findFirstLeafRepeat(DOMElement $node): CheckList
    {
        $min_repeat = $node->getAttribute("min");

        $list = $this->findFirstLeaf($node->firstChild);

        if ($min_repeat == 0) {
            $list->setTerminal(false);
        }

        return $list;
    }

    public function findFirstLeafOption(DOMElement $node): CheckList
    {
        $list = $this->findFirstLeaf($node->firstChild);
        $list->setTerminal(false);

        return $list;
    }

    public function findFirstLeafChoice(DOMElement $node): CheckList
    {
        $list = $this->findFirstLeaf($node->firstChild);
        $first = true;
        foreach ($node->childNodes as $child) {
            if ($first) {
                $first = false;
                continue;
            }
            $childList = $this->findFirstLeaf($child);
            $list->mergeList($childList);
        }

        return $list;
    }

    public function findFirstLeafIdentifier(DOMElement $node): CheckList
    {
        $value = $node->getAttribute("value");
        $rule = $this->rules[$value];

        return $this->findFirstLeafRule($rule);
    }

    public function findFirstLeafTokenid(DOMElement $node): CheckList
    {
        $token = $node->getAttribute("value");

        $item = new CheckItem($node, $token);

        return new CheckList($item);
    }

    public function findFirstLeafTerminal(DOMElement $node): CheckList
    {
        $value = $node->getAttribute("value");
        if (trim($value, "A..Za..z0..9_") == "") {
            $token = "IDENT";
        } else {
            $token = "SYMBOL";
        }

        $item = new CheckItem($node, $token, $value);

        return new CheckList($item);
    }

}