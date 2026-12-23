<?php

namespace Ssaezba\Grammar\Grammar;

use Ssaezba\Grammar\Grammar\SyntaxTree\NextItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\TokenType;
use Ssaezba\Grammar\Model\Keyword;
use Ssaezba\Grammar\Contracts\GrammarElementInterface;

class BaseKeyword extends Keyword implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        $syntaxItem = SyntaxItem::create();

        $syntaxItem->addToken(TokenType::Keyword, $this->getValue(), $this->getNodeId());

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntaxTree()->addToNextItems($selfItem);
    }

    public function resolveConflicts(): void
    {
        // Nothing to do
    }

}
