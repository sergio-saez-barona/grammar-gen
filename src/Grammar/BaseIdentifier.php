<?php

namespace Ssaezba\Grammar\Grammar;

use Ssaezba\Grammar\Contracts\GrammarElementInterface;
use Ssaezba\Grammar\Grammar\SyntaxTree\NextItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\TokenType;
use Ssaezba\Grammar\Model\Identifier;
use Ssaezba\AppSupport\Support\Facades\Log;

class BaseIdentifier extends Identifier implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        $syntaxItem = SyntaxItem::create();

        $syntaxItem->addToken(TokenType::Identifier, $this->getValue(), $this->getNodeId());

        $this->addNode($syntaxItem);

        $syntaxRule = $this->getGrammar()->getSyntaxTree()->findInRules($this->getValue());
        if (is_null($syntaxRule)) {
            /** @var BaseRule $rule */
            $rule = $this->getGrammar()->findInRules($this->getValue());
            $rule->computeSyntaxItem();
        }

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $grammar = $this->getGrammar();
        $syntax = $grammar->getSyntaxTree();
        $syntax->addToNextItems($selfItem);

        // Find referred rule
        $rule = $grammar->findInRules($this->getValue());

        // Update next item of that rule
        $syntax->findInNextItems($rule->getNodeId())->mergeNextItem($selfItem);
    }

    public function resolveConflicts(): void
    {
        // Nothing to do
    }

}
