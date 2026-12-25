<?php

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TokenType;
use Ssaezba\GrammarGen\Model\Keyword;
use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;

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
