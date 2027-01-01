<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TokenType;
use Ssaezba\GrammarGen\Model\Identifier;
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

        // A rule that can match nothing does not hide the elements that follow it in a sequence
        $syntaxItem->setEmpty($this->getGrammar()->isNullableRule($this->getValue()));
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
