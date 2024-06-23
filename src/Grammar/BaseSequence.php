<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Sequence;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseSequence extends Sequence implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct()
    {
        parent::__construct();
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

        // Merge required children to build parent syntax
        $syntaxItem = SyntaxItem::create();
        foreach ($childrenSyntax as $childSyntax) {
            $syntaxItem->mergeSyntaxItem($childSyntax, $this->getNodeId());
            // If one child is not empty, then the sequence is not empty
            $syntaxItem->setEmpty($childSyntax->hasEmpty());

            if (!$syntaxItem->hasEmpty()) {
                break;
            }
        }

        // Resolve identifiers
        $syntaxItem->resolveIdentifiers($this->getGrammar()->getSyntaxTree(), $this->getNodeId());

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntaxTree()->addToNextItems($selfItem);

        $lastItem = null;
        $lastChild = null;
        /** @var GrammarElementInterface $child */
        foreach ($this->getChildren() as $child) {
            if (!is_null($lastItem)) {
                // First fill the child's NextItem
                $lastItem->addReference($child->getNodeId());
                // Then say your child that computes their children next items
                $lastChild->computeNextItem($lastItem);
            }

            $lastItem = NextItem::createNext($child->getNodeId());
            $lastChild = $child;
        }

        // Clone parent's next item
        $lastItem->mergeNextItem($selfItem);
        $lastChild->computeNextItem($lastItem);
    }

    public function resolveConflicts(): void
    {
        /** @var GrammarElementInterface $child */
        foreach ($this->getChildren() as $child) {
            $child->resolveConflicts();
        }
    }

}
