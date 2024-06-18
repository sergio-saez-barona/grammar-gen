<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxNode;
use ItiCps\IGrammar\Model\Rule;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseRule extends Rule implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $syntaxItem = $child->computeSyntaxItem();

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

}
