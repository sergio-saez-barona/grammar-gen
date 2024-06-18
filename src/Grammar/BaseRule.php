<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxNode;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxRule;
use ItiCps\IGrammar\Model\Rule;

class BaseRule extends Rule implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addRule(SyntaxItem $syntaxItem): void
    {
        $rule = SyntaxRule::createRule($this->getName(), $syntaxItem);
        $this->getGrammar()->getSyntax()->addToRules($rule);
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        $syntax = $this->getGrammar()->getSyntax();

        // Add the rule with no syntax, to avoid recursion
        $rule = SyntaxRule::createRule($this->getName(), $this->getNodeId(), null);
        $syntax->addToRules($rule);

        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $syntaxItem = $child->computeSyntaxItem();

        // Set the computed syntax
        $rule->setSyntax($syntaxItem);

        // Resolve identifiers
        $syntaxItem->resolveIdentifiers($this->getGrammar()->getSyntax());

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        // Grammar already has register all the rules

        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        // Create child next item
        $nextItem = NextItem::createNext($child->getNodeId());
        // Set the next item alias to the rule id
        $nextItem->addAlias($this->getNodeId());
        // Say your child that computes its children's next items
        $child->computeNextItem($nextItem);
    }

}
