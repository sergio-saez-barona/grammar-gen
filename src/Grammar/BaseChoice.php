<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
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
        }

        // Resolve identifiers
        $syntaxItem->resolveIdentifiers($this->getGrammar()->getSyntax());

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntax()->addToNextItems($selfItem);

        /** @var GrammarElementInterface $child */
        foreach ($this->getChildren() as $child) {
            $this->createChildNextItem($child, $selfItem);
        }
    }

}
