<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Model\Choice;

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

        // If any choice member is empty, the choice has to be checked
        if ($syntaxItem->hasEmpty()) {
            $nextItem = $syntaxTree->getNextSyntax($this->getNodeId());

            $this->conditionSyntaxItem =
                $syntaxItem->getConditionSyntaxItem($syntaxTree, $nextItem, $this->getGrammar()->getMaxK());

        }

    }

}
