<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxTree;
use ItiCps\IGrammar\Model\Grammar;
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

    public function computeSyntax(): void
    {
        $this->computeItemSyntax();
        $this->computeNextSyntax();
    }

    /**
     * Compute syntax for every rule in the grammar
     */
    private function computeItemSyntax(): void
    {
        /** @var BaseRule $rule */
        foreach ($this->getRules() as $rule) {
            if (!$this->syntax->findInRules($rule->getName())) {
                // Log::info("Computing syntax of rule '{$rule->getName()}'");
                $rule->computeSyntaxItem();
            // } else {
                // Log::info("Syntax of rule '{$rule->getName()}' already computed");
            }
        }

        // Resolve pending nodes
        foreach ($this->syntax->getNodes() as $syntaxNode) {
            $syntaxNode->getSyntax()->resolveIdentifiers($this->syntax);
        }

        // $this->printSyntax($rule);

    }

    private function computeNextSyntax(): void
    {
        /** @var BaseRule $rule */
        $firstRule = true;
        foreach ($this->getRules() as $rule) {
            // Create rule next item
            $nextItem = NextItem::createNext($rule->getNodeId());
            if ($firstRule) {
                $firstRule = false;
                $nextItem->addReference("EOF");
            }
            $this->syntax->addToNextItems($nextItem);
        }

        foreach ($this->getRules() as $rule) {
            // Create rule next item
            $nextItem = $this->syntax->findInNextItems($rule->getNodeId());
            // Say the rule that computes its child's next item
            $rule->computeNextItem($nextItem);
        }

        // Resolve pending aliases
        foreach ($this->syntax->getNextItems() as $nextItem) {
            $aliases_l = $nextItem->getAliases();
            foreach ($aliases_l as $alias) {
                $ruleNextItem = $this->syntax->findInNextItems($alias->getNodeId());
                foreach ($ruleNextItem->getReferences() as $reference) {
                    $nextItem->addReference($reference->getNodeId());
                }
                $nextItem->removeFromAliases($alias);
            }
        }

        // $this->printNextSyntax();

    }

    /**
     * @param BaseRule|\ItiCps\IGrammar\Model\Rule $rule
     * @return void
     */
    public function printSyntax(BaseRule|\ItiCps\IGrammar\Model\Rule $rule): void
    {
        Log::info("**** RULES ****");
        foreach ($this->syntax->getRules() as $syntaxRule) {
            Log::info("Rule: {$syntaxRule->getName()} ({$rule->getNodeId()})");
            $syntaxRule->getSyntax()->print();
        }

        Log::info("");
        Log::info("**** NODES ****");
        foreach ($this->syntax->getNodes() as $syntaxNode) {
            Log::info("Node: {$syntaxNode->getNodeId()}");
            $syntaxNode->getSyntax()->print();
        }
    }

    /**
     * @return void
     */
    public function printNextSyntax(): void
    {
        Log::info("**** RULES ****");
        foreach ($this->syntax->getRules() as $syntaxRule) {
            Log::info("Rule: {$syntaxRule->getName()}");
            $this->syntax->findInNextItems($syntaxRule->getNodeId())->print();
        }

        Log::info("");
        Log::info("**** NODES ****");
        foreach ($this->syntax->getNodes() as $syntaxNode) {
            Log::info("Node: {$syntaxNode->getNodeId()}");
            $this->syntax->findInNextItems($syntaxNode->getNodeId())->print();
        }
    }
}
