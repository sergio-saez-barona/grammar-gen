<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\TokenType;
use ItiCps\IGrammar\Model\Identifier;

class BaseIdentifier extends Identifier implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        $syntaxItem = SyntaxItem::create();

        $syntaxItem->addToken(TokenType::Identifier, $this->getValue(), $this->getNodeId());

        $this->addNode($syntaxItem);

        $syntaxRule = $this->getGrammar()->getSyntax()->findInRules($this->getValue());
        if (is_null($syntaxRule)) {
            /** @var BaseRule $rule */
            $rule = $this->getGrammar()->findInRules($this->getValue());
            $rule->computeSyntaxItem();
        }

        return $syntaxItem;
    }

}
