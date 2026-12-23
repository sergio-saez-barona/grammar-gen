<?php

namespace Ssaezba\Grammar\Grammar;

use Ssaezba\Grammar\Contracts\GrammarElementInterface;
use Ssaezba\Grammar\Grammar\SyntaxTree\NextItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxTreeNode;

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