<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxTreeNode;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxTree;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TokenType;
use Ssaezba\GrammarGen\Model\Grammar;
use Ssaezba\GrammarGen\DOM\EBNFGrammar;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;

class BaseGrammar extends Grammar
{
    private EBNFGrammar $textGrammar;
    private SyntaxTree $syntaxTree;
    protected ?BaseRule $currentRule = null;

    private int $maxK;

    function __construct()
    {
        parent::__construct();

        $this->syntaxTree = SyntaxTree::create();
        $this->maxK = Config::get("code.options.max-k");
    }

    public function getCurrentRule(): ?BaseRule
    {
        return $this->currentRule;
    }

    public function getTextGrammar(): EBNFGrammar
    {
        return $this->textGrammar;
    }

    public function setTextGrammar(EBNFGrammar $textGrammar): void
    {
        $this->textGrammar = $textGrammar;
    }

    public function getFirstRule(): ?BaseRule
    {
        return array_values($this->getRules())[0];
    }

    public function getMaxK(): int
    {
        return $this->maxK;
    }

    /**
     * @return SyntaxTree
     */
    public function getSyntaxTree(): SyntaxTree
    {
        return $this->syntaxTree;
    }

    /** @var array<string, bool> Rules that can match nothing, by rule name */
    private array $nullableRules = [];

    /**
     * True if the rule can match nothing (it is made of options, loops with minimum 0 and rules that can match nothing)
     */
    public function isNullableRule(string $name): bool
    {
        return $this->nullableRules[$name] ?? false;
    }

    /**
     * Computes the rules that can match nothing. The syntax of a sequence depends on it: the elements after
     * a rule that can be empty are also possible first tokens of the sequence.
     */
    private function computeNullableRules(): void
    {
        foreach ($this->getRules() as $rule) {
            $this->nullableRules[$rule->getName()] = false;
        }
        do {
            $changed = false;
            foreach ($this->getRules() as $rule) {
                if (!$this->nullableRules[$rule->getName()] && $this->isNullable($rule->getChild())) {
                    $this->nullableRules[$rule->getName()] = true;
                    $changed = true;
                }
            }
        } while ($changed);
    }

    private function isNullable(object $element): bool
    {
        return match (true) {
            $element instanceof BaseSequence => array_reduce(
                $element->getChildren(), fn(bool $all, $child) => $all && $this->isNullable($child), true),
            $element instanceof BaseChoice => array_reduce(
                $element->getChildren(), fn(bool $any, $child) => $any || $this->isNullable($child), false),
            $element instanceof BaseOption => true,
            $element instanceof BaseRepeat => $element->getMin() == 0 || $this->isNullable($element->getChild()),
            $element instanceof BaseGroup => $this->isNullable($element->getChild()),
            $element instanceof BaseIdentifier => $this->isNullableRule($element->getValue()),
            default => false,
        };
    }

    public function computeSyntax(): void
    {
        $this->computeNullableRules();
        $this->computeItemSyntax();
        $this->computeNextSyntax();
        $this->resolveConflicts();
    }

    /**
     * Compute syntax for every rule in the grammar
     */
    private function computeItemSyntax(): void
    {
        /** @var BaseRule $rule */
        foreach ($this->getRules() as $rule) {
            if (!$this->syntaxTree->findInRules($rule->getName())) {
                $rule->computeSyntaxItem();
            }
        }

        $this->resolveIdentifiers();
        // $this->printSyntax();

    }

    /**
     * Replaces the identifiers of every syntax item by the syntax of the rules they refer to.
     *
     * The identifiers of an item are always in first position, so the rules can refer to each other
     * through them in any order (also in cycles that do not start with an identifier, like
     * "a ::= 'x' { b }*" and "b ::= a"). The syntax of the rules is computed as a closure: the items
     * are merged until none of them grows (fixed point). A rule that reaches itself through the
     * identifiers is left-recursive.
     */
    private function resolveIdentifiers(): void
    {
        $items = [];
        foreach ($this->syntaxTree->getRules() as $syntaxRule) {
            $items[] = [$syntaxRule->getSyntax(), $syntaxRule->getNodeId(), $syntaxRule];
        }
        foreach ($this->syntaxTree->getNodes() as $syntaxNode) {
            $items[] = [$syntaxNode->getSyntax(), $syntaxNode->getNodeId(), null];
        }
        do {
            $changed = false;
            foreach ($items as [$item, $ownerId]) {
                $before = $item->getSignature();
                $item->resolveIdentifiers($this->syntaxTree, $ownerId);
                if ($item->getSignature() != $before) {
                    $changed = true;
                }
            }
        } while ($changed);
        foreach ($items as [$item, $ownerId, $syntaxRule]) {
            $identifiers = $item->removeIdentifiers();
            if (!is_null($syntaxRule) && in_array($syntaxRule->getName(), $identifiers)) {
                Log::warning("Grammar is left-recursive. Offending rule: '{$syntaxRule->getName()}'");
            }
        }
        // An element that cannot start with any token would be silently dropped from the parser
        foreach ($this->syntaxTree->getNodes() as $syntaxNode) {
            $item = $syntaxNode->getSyntax();
            if (!$item->hasEmpty() && count($item->getTypeItems()) == 0) {
                Log::error("The element '{$syntaxNode->getNodeId()}' cannot start with any token (left recursion?)");
            }
        }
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
            $this->syntaxTree->addToNextItems($nextItem);
        }

        foreach ($this->getRules() as $rule) {
            // Create rule next item
            $nextItem = $this->syntaxTree->findInNextItems($rule->getNodeId());
            // Say the rule that computes its child's next item
            $rule->computeNextItem($nextItem);
        }

        // Resolve pending aliases
        foreach ($this->syntaxTree->getNextItems() as $nextItem) {
            $aliases_l = $nextItem->getAliases();
            foreach ($aliases_l as $alias) {
                $ruleNextItem = $this->syntaxTree->findInNextItems($alias->getNodeId());
                foreach ($ruleNextItem->getReferences() as $reference) {
                    $nextItem->addReference($reference->getNodeId());
                }
                $nextItem->deleteFromAliases($alias);
            }
        }

        // Add EOF next item
        $eofItem = SyntaxItem::create();
        $eofItem->addToken(TokenType::EOF, "EOF", "EOF");

        $eofNode = SyntaxTreeNode::createNode("EOF", $eofItem);
        $this->syntaxTree->addToNodes($eofNode);

        $eofNext = NextItem::createNext("EOF");
        //        $eofNext->setSyntax($eofItem);
        $this->syntaxTree->addToNextItems($eofNext);

        // $this->printNextSyntax();

    }

    public function resolveConflicts(): void
    {
        /** @var BaseRule $rule */
        foreach ($this->getRules() as $rule) {
            $this->currentRule = $rule;
            // Say the rule that computes its child's next item
            $rule->resolveConflicts();
        }
        $this->currentRule = null;
    }

    /**
     * @return void
     */
    public function printSyntax(): void
    {
        Log::info("**** RULES ****");
        foreach ($this->syntaxTree->getRules() as $syntaxRule) {
            Log::info("Rule: {$syntaxRule->getName()} ({$syntaxRule->getNodeId()})");
            $syntaxRule->getSyntax()->print();
        }

        Log::info("");
        Log::info("**** NODES ****");
        foreach ($this->syntaxTree->getNodes() as $syntaxNode) {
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
        foreach ($this->syntaxTree->getRules() as $syntaxRule) {
            Log::info("Rule: {$syntaxRule->getName()}");
            $this->syntaxTree->findInNextItems($syntaxRule->getNodeId())->print();
        }

        Log::info("");
        Log::info("**** NODES ****");
        foreach ($this->syntaxTree->getNodes() as $syntaxNode) {
            Log::info("Node: {$syntaxNode->getNodeId()}");
            $this->syntaxTree->findInNextItems($syntaxNode->getNodeId())->print();
        }
    }
}
