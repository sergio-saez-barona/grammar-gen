<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxTree;
use ItiCps\IGrammar\Model\Grammar;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\IGrammar\Model\SyntaxItem;
use ItiCps\Support\Facades\Log;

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

    /**
     * @return SyntaxTree
     */
    public function getSyntax(): SyntaxTree
    {
        return $this->syntax;
    }

    /**
     * Compute syntax for every rule in the grammar
     */
    public function computeItemSyntax(): void
    {
        /** @var BaseRule $rule */
        foreach ($this->getRules() as $rule) {
            if (!$this->syntax->findInRules($rule->getName())) {
                Log::info("Computing syntax of rule '{$rule->getName()}'");
                $rule->computeSyntaxItem();
            } else {
                Log::info("Syntax of rule '{$rule->getName()}' already computed");
            }
        }

        // Resolve pending nodes
        foreach ($this->syntax->getNodes() as $syntaxNode) {
            $syntaxNode->getSyntax()->resolveIdentifiers($this->syntax);
        }

        // DEBUG
        Log::info("**** RULES ****");
        foreach ($this->syntax->getRules() as $syntaxRule) {
            Log::info("Rule: {$syntaxRule->getName()}");
            $syntaxRule->getSyntax()->print();
        }

        Log::info("");
        Log::info("**** NODES ****");
        foreach ($this->syntax->getNodes() as $syntaxNode) {
            Log::info("Node: {$syntaxNode->getNodeId()}");
            $syntaxNode->getSyntax()->print();
        }
    }

}
