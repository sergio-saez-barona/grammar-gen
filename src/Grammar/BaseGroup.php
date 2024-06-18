<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Group;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseGroup extends Group implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        // Syntax pass through
        $syntaxItem = $child->computeSyntaxItem();

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

}
