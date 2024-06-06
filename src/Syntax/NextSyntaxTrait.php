<?php


namespace ItiCps\IGrammar\Syntax;

use DOMElement;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

trait NextSyntaxTrait
{
    /** @var SyntaxItem[] */
    protected $nextItems = [];

    /** @var DOMElement[][] */
    protected array $nextAlias = [];

    public function beforeNextSyntax(DOMElement $node)
    {
        $nodeInfo = $this->nodeInfo($node);

        Log::debug("BEGIN next $nodeInfo {");
        Log::incTab(LogLevel::DEBUG);
    }

    public function afterNextSyntax(DOMElement $node)
    {
        $nodeInfo = $this->nodeInfo($node, false);

        Log::decTab(LogLevel::DEBUG);
        Log::debug("} END $nodeInfo");
    }

    public function nextSyntaxRule(DOMElement $node)
    {
        // Next item alias for its child
        // The rule is an alias for the first/unique child
        $this->addNextAlias($node->firstChild, $node);

    }

    public function nextSyntaxChoice(DOMElement $node)
    {
        // Next item alias are the same for all their children
        foreach ($node->childNodes as $child) {
            $this->addNextAlias($child, $node);
        }
    }

    public function nextSyntaxRepeat(DOMElement $node)
    {
        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $node);

        // As its child is in a loop, the child's first syntax item is also part of the next set
        // $repeatItem = $this->getNodeSyntax($node->firstChild);

        // $this->addNextItem($node->firstChild, $repeatItem);
    }

    public function nextSyntaxOption(DOMElement $node)
    {
        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $node);
    }

    public function nextSyntaxGroup(DOMElement $node)
    {
        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $node);
    }

    public function nextSyntaxSequence(DOMElement $node)
    {
        // Set alias for the sequence members
        $lastEmpty = true; // Last element always inherits the parent alias
        for ($child = $node->lastChild; !is_null($child) && $lastEmpty; $child = $child->previousSibling) {
            if ($lastEmpty) {
                $this->addNextAlias($child, $node);
                Log::debug("SET ALIAS {$this->nodeInfo($child)} <- {$this->nodeInfo($node)}");
            }

            $lastEmpty = $this->getFirstSyntax($child)->hasEmpty();
        }

        // Merge first syntax of the next element as the next syntax.
        for ($child = $node->firstChild; !is_null($child); $child = $child->nextSibling) {
            // We merge the first syntax of next items until one of them has not empty item
            $lastEmpty = true; // initial condition to apply the merge to this child
            for ($nextChild = $child->nextSibling; !is_null($nextChild) && $lastEmpty; $nextChild = $nextChild->nextSibling) {
                $nextSyntax = $this->getFirstSyntax($nextChild);
                $lastEmpty = $nextSyntax->hasEmpty();
                Log::debug("MERGE {$this->nodeInfo($child)} <- {$this->nodeInfo($nextChild)}");
                $this->addNextItem($child, $nextSyntax);
            }
        }
    }

    public function nextSyntaxIdentifier(DOMElement $node)
    {
        $name = $node->getAttribute("value");
        $nodeList = $this->xpath->query("/syntax/rule[@id='$name']");
        if ($nodeList->count() == 0) {
            Log::critical($node->getAttribute("position") . ": Rule '$name' not found!");
        }

        /** @var DOMElement $rule */
        $rule = $nodeList->item(0);

        // Next item alias for its child
        $this->addNextAlias($rule, $node);
    }

    protected function initNextItems()
    {
        foreach ($this->syntax as $nodeId => $syntax) {
            $this->nextAlias[$nodeId] = [];
            $this->nextItems[$nodeId] = new SyntaxItem();
        }
    }

    protected function addNextAlias(DOMElement $node, DOMElement $alias)
    {
        $nodeId = $node->getAttribute("nodeId");
        $aliasId = $alias->getAttribute("nodeId");

        // echo "  ADD ALIAS: $nodeId += '$alias'\n";
        $this->nextAlias[$nodeId][$aliasId] = $alias;
    }

    protected function addNextItem(DOMElement $node, SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        // echo "  ADD ITEM: $nodeId\n";
        // $value->dump(1);
        $this->nextItems[$nodeId]->mergeItem($value);
    }

}