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
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxTreeNode;

trait BaseElementTrait
{
    public function getGrammar() : BaseGrammar
    {
        return app("grammar");
    }

    public function addNode(SyntaxItem $syntaxItem): void
    {
        $node = SyntaxTreeNode::createNode($this->getNodeId(), $syntaxItem);
        $this->getGrammar()->getSyntaxTree()->addToNodes($node);
    }

    /**
     * @param GrammarElementInterface $child
     * @param NextItem $selfItem
     * @return void
     */
    public function createChildNextItem(GrammarElementInterface $child, NextItem $selfItem): void
    {
        // Create child next item
        $nextItem = NextItem::createNext($child->getNodeId());
        // Set the next item to your parent's next item
        $nextItem->mergeNextItem($selfItem);
        // Say your child that computes their children next items
        $child->computeNextItem($nextItem);
    }

}