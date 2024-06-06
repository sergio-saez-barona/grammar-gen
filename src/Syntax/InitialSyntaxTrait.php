<?php


namespace ItiCps\IGrammar\Syntax;

use DOMElement;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

trait InitialSyntaxTrait
{
    public function beforeInitialSyntax(DOMElement $node)
    {
        $nodeInfo = $this->nodeInfo($node);

        Log::debug("BEGIN initial $nodeInfo {");
        Log::incTab(LogLevel::DEBUG);
    }

    public function afterInitialSyntax(DOMElement $node)
    {
        $nodeInfo = $this->nodeInfo($node, false);

        Log::decTab(LogLevel::DEBUG);
        Log::debug("} END $nodeInfo");
    }

    public function initialSyntaxRule(DOMElement $node)
    {
        $name = $node->getAttribute("name");

        // Visitor pattern ensures that child nodes are visited first
        $firstChildSyntax = $this->getNodeSyntax($node->firstChild);
        $this->rules[$name] = $firstChildSyntax;

        $nodeId = $node->getAttribute('nodeId');
        Log::debug("RULE: {$nodeId} <- {$node->firstChild->getAttribute('nodeId')}");

        $this->setNodeSyntax($node, $firstChildSyntax);
    }

    public function initialSyntaxChoice(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");
        $choiceItem = new SyntaxItem();

        /** @var DOMElement $child */
        $emptyCount = 0;
        foreach ($node->childNodes as $child) {
            $childId = $child->getAttribute("nodeId");

            $childItem = $this->getNodeSyntax($child);
            if ($childItem->hasEmpty()) {
                $emptyCount++;
            }

            $choiceItem->mergeItem($childItem, $childId);
        }

        if ($emptyCount > 1) {
            foreach ($node->childNodes as $child) {
                $childId = $child->getAttribute("nodeId");

                $childItem = $this->getNodeSyntax($child);
                if ($childItem->hasEmpty()) {
                    Log::error("Node '$childId' has EMPTY");
                }
            }
            Log::critical("More than one empty option in choice '{$nodeId}'.\nThe grammar is ambiguous.\nLook into the DOM file to locate the problem!");
        } elseif ($emptyCount == 1) {
            $choiceItem->setEmpty(true);
        }

        $this->setNodeSyntax($node, $choiceItem);
    }

    public function initialSyntaxRepeat(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");
        $repeatItem = new SyntaxItem();

        // Sets the 'first' from its first child
        $childItem = $this->getNodeSyntax($node->firstChild);

        if ($childItem->hasEmpty()) {
            Log::critical("Repeat node '{$nodeId}' has an empty body.\nThe grammar is ambiguous.\nLook into the DOM file to locate the problem!");
        }

        $repeatItem->mergeItem($childItem);

        if ($node->getAttribute("min") == 0) {
            // Adds an empty token since the minimum number of repetitions is zero
            $repeatItem->setEmpty(true);
        }

        // Reassigns the ownerId
        $this->mergeNodeSyntax($node, $repeatItem);
    }

    public function initialSyntaxOption(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Sets the 'first' from its first child
        $optionItem = $this->getNodeSyntax($node->firstChild);

        // Adds an empty token since the first child is optional
        $optionItem->setEmpty(true);

        // Reasigna el ownerId
        $this->mergeNodeSyntax($node, $optionItem);
    }

    public function initialSyntaxGroup(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $groupItem = $this->getNodeSyntax($node->firstChild);

        $this->setNodeSyntax($node, $groupItem);
    }

    public function initialSyntaxSequence(DOMElement $node)
    {
        $sequenceItem = new SyntaxItem();

        $hasEmpty = false;
        foreach ($node->childNodes as $child) {
            $hasEmpty = false;

            $childItem = $this->getNodeSyntax($child);
            $sequenceItem->mergeItem($childItem);

            if ($childItem->hasEmpty()) {
                $hasEmpty = true;
            } else {
                break;
            }
        }

        $sequenceItem->setEmpty($hasEmpty);

        $this->setNodeSyntax($node, $sequenceItem);
    }

    public function initialSyntaxIdentifier(DOMElement $node)
    {
        // Get the name of the non-terminal
        $name = $node->getAttribute("value");

        // If the rule is not resolved yet, then it is pending=null
        $ruleSyntax = $this->rules[$name] ?? null;

        $this->setNodeSyntax($node, $ruleSyntax);
    }

    public function initialSyntaxTokenId(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $tokenIdItem = new SyntaxItem();

        $value = $node->getAttribute("value");

        // Tokens have no fixed value
        $newToken = new SyntaxToken(TokenTypeItem::TOKENID, $value, $nodeId);

        $tokenIdItem->addToken($newToken);

        $this->setNodeSyntax($node, $tokenIdItem);
    }

    public function initialSyntaxTerminal(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $terminalItem = new SyntaxItem();

        // Find out if it is a symbol or a keyword
        $value = $node->getAttribute("value");
        if (trim($value, "A..Za..z0..9_") == "") {
            $type = TokenTypeItem::KEYWORD;
        } else {
            $type = TokenTypeItem::SYMBOL;
        }

        $terminalToken = new SyntaxToken($type, $value, $nodeId);

        $terminalItem->addToken($terminalToken);

        $this->setNodeSyntax($node, $terminalItem);
    }

    private function dumpNode(DOMElement $node): string
    {
        if ($node->tagName == "rule") {
            return "Rule: {$node->getAttribute("nodeId")}";
        } else {
            return $this->dumpNode($node->parentNode) . " -> " . $node->getAttribute("nodeId");
        }
    }

}