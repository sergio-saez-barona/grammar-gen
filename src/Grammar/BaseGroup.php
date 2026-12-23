<?php

namespace Ssaezba\Grammar\Grammar;

use Ssaezba\Grammar\Grammar\SyntaxTree\NextItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\Grammar\Model\Group;
use Ssaezba\Grammar\Contracts\GrammarElementInterface;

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
        $childSyntax = $child->computeSyntaxItem();

        $syntaxItem = SyntaxItem::create();
        $syntaxItem->mergeSyntaxItem($childSyntax, $this->getNodeId());

        // Resolve identifiers
        $syntaxItem->resolveIdentifiers($this->getGrammar()->getSyntaxTree(), $this->getNodeId());

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntaxTree()->addToNextItems($selfItem);

        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $this->createChildNextItem($child, $selfItem);
    }

    public function resolveConflicts(): void
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $child->resolveConflicts();
    }

}
