<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Model\Sequence;
use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;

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
