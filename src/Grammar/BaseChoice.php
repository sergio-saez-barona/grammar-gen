<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Code\Php\PhpCondition;
use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Choice;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\Support\Facades\Log;

class BaseChoice extends Choice implements GrammarElementInterface
{
    use BaseElementTrait;

    private ?SyntaxItem $conditionSyntaxItem = null;

    function __construct()
    {
        parent::__construct();
    }

    public function getConditionSyntaxItem(): ?SyntaxItem
    {
        return $this->conditionSyntaxItem;
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        // Compute children syntax
        $childrenSyntax = [];
        /** @var GrammarElementInterface $child */
        foreach ($this->getChildren() as $child) {
            $childItem = $child->computeSyntaxItem();
            $childrenSyntax[] = $childItem;
        }

        // Merge all children to build parent syntax
        $syntaxItem = SyntaxItem::create();
        foreach ($childrenSyntax as $childSyntax) {
            $syntaxItem->mergeSyntaxItem($childSyntax, $this->getNodeId());
        }

        // Resolve identifiers
        $syntaxItem->resolveIdentifiers($this->getGrammar()->getSyntaxTree(), $this->getNodeId());

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntaxTree()->addToNextItems($selfItem);

        /** @var GrammarElementInterface $child */
        foreach ($this->getChildren() as $child) {
            $this->createChildNextItem($child, $selfItem);
        }
    }

    public function resolveConflicts(): void
    {
        /** @var GrammarElementInterface $child */
        foreach ($this->getChildren() as $child) {
            $child->resolveConflicts();
        }

        // Compute conditions
        $syntaxTree = $this->getGrammar()->getSyntaxTree();
        $syntaxItem = $syntaxTree->getItemSyntax($this->getNodeId());

//        Log::info("Rule: {$this->getGrammar()->getCurrentRule()?->getName()} Choice: {$this->getNodeId()}");

        // If any choice member is empty, the choice has to be checked
        if ($syntaxItem->hasEmpty()) {
            $nextItem = $syntaxTree->getNextSyntax($this->getNodeId());

            $this->conditionSyntaxItem =
                $syntaxItem->getConditionSyntaxItem($syntaxTree, $nextItem, $this->getGrammar()->getMaxK());

//            $this->conditionSyntaxItem->print();
//            $expression = PhpCondition::getSyntaxCondition($this->conditionSyntaxItem);
//            Log::info( "  EXPR: " . $expression);
        }

    }

}
