<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxTree;
use ItiCps\IGrammar\Model\Grammar;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\IGrammar\Model\SyntaxItem;

class BaseGrammar extends Grammar
{
    private SyntaxTree $syntax;

    /** @var SyntaxItem[] $rules */
    private array $rules;

    function __construct()
    {
        parent::__construct();

        $this->syntax = SyntaxTree::create();
    }

    public function getFirstRule(): ?BaseRule
    {
        $rules = $this->getRules();
        return reset($rules);
    }

    public function computeItemSyntax(): void
    {
        /** @var BaseRule $rule */
        foreach ($this->getRules() as $rule) {
            $item = $rule->computeSyntaxItem();
            $rules[$rule->getName()] = $item;
        }
    }

    /**
     * @return SyntaxTree
     */
    public function getSyntax(): SyntaxTree
    {
        return $this->syntax;
    }

}
