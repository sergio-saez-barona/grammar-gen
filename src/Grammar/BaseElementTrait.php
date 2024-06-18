<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxNode;

trait BaseElementTrait
{
    public function getGrammar() : BaseGrammar
    {
        return app("grammar");
    }

    public function addNode(SyntaxItem $syntaxItem): void
    {
        $node = SyntaxNode::createNode($this->getNodeId(), $syntaxItem);
        $this->getGrammar()->getSyntax()->addToNodes($node);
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