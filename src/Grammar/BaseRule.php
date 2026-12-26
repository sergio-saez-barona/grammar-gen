<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxTreeNode;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxRule;
use Ssaezba\GrammarGen\Model\Rule;
use Ssaezba\AppSupport\Support\Facades\Log;

class BaseRule extends Rule implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        $syntax = $this->getGrammar()->getSyntaxTree();

        // Add the rule with no syntax, to avoid recursion
        $rule = SyntaxRule::createRule($this->getName(), $this->getNodeId(), null);
        $syntax->addToRules($rule);

        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $childSyntax = $child->computeSyntaxItem();

        $ruleSyntax = SyntaxItem::create();
        $ruleSyntax->mergeSyntaxItem($childSyntax, $this->getNodeId());

        // Resolve identifiers
        $ruleSyntax->resolveIdentifiers($this->getGrammar()->getSyntaxTree(), $this->getNodeId());

        // Set the computed syntax
        $rule->setSyntax($ruleSyntax);

        return $ruleSyntax;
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

    public function resolveConflicts(): void
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $child->resolveConflicts();
    }

}
