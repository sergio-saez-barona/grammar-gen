<?php

namespace ItiCps\IGrammar\Grammar;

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
}