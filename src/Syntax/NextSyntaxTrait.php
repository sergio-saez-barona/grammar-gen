<?php


namespace IGrammar\Syntax;

use DOMElement;
use ItiCps\Support\Facades\Log;

trait NextSyntaxTrait
{
    public function nextSyntaxRule(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);

    }

    public function nextSyntaxChoice(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias are the same for all their children
        foreach ($node->childNodes as $child) {
            $this->addNextAlias($child, $nodeId);
        }
    }

    public function nextSyntaxRepeat(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);

        // As its child is in a loop, the child's first syntax item is also part of the next set
        // $repeatItem = $this->getNodeSyntax($node->firstChild);

        // $this->addNextItem($node->firstChild, $repeatItem);
    }

    public function nextSyntaxOption(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);
    }

    public function nextSyntaxGroup(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);
    }

    public function nextSyntaxSequence(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Set alias for the sequence members
        $lastEmpty = true; // Last element always inherits the parent alias
        for ($child = $node->lastChild; !is_null($child) && $lastEmpty; $child = $child->previousSibling) {
            $childFirstSyntax = $this->getFirstSyntax($child);
            if ($lastEmpty) {
                $this->addNextAlias($child, $nodeId);
            }
            $lastEmpty = $childFirstSyntax->hasEmpty();
        }

        // Merge first syntax of the next element as the next syntax.
        for ($child = $node->firstChild; !is_null($child); $child = $child->nextSibling) {
            // We merge the first syntax of next items until one of them has not empty item
            $lastEmpty = true; // initial condition to apply the merge to the this child
            for ($nextChild = $child->nextSibling; !is_null($nextChild) && $lastEmpty; $nextChild = $nextChild->nextSibling) {
                $nextSyntax = $this->getFirstSyntax($nextChild);
                $lastEmpty = $nextSyntax->hasEmpty();
                $this->addNextItem($child, $nextSyntax);
            }
        }
    }

    public function nextSyntaxIdentifier(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $name = $node->getAttribute("value");
        $nodeList = $this->xpath->query("/syntax/rule[@id='$name']");
        if ($nodeList->count() == 0) {
            Log::critical($node->getAttribute("position") . ": Rule '$name' not found!");
        }

        /** @var DOMElement $rule */
        $rule = $nodeList->item(0);

        // Next item alias for its child
        // echo "Adding '$nodeId' to {$rule->getAttribute('name')}\n";
        $this->addNextAlias($rule, $nodeId);
    }

}