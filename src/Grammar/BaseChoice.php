<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Choice;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseChoice extends Choice implements GrammarElementInterface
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

        // Merge all children to build parent syntax
        $syntaxItem = SyntaxItem::create();
        foreach ($childrenSyntax as $child) {
            $syntaxItem->mergeSyntaxItem($child);

            if ($child->hasEmpty()) {
                // If one child can be empty, the choice can be empty
                $syntaxItem->setEmpty(true);
            }
        }

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

}
