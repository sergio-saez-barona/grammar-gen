<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Option;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseOption extends Option implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $syntaxItem = clone $child->computeSyntaxItem();
        $syntaxItem->setEmpty(true);

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

}
