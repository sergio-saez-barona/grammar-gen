<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Repeat;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseRepeat extends Repeat implements GrammarElementInterface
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
        $syntaxItem->setEmpty($this->getMin() == 0);

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

}
