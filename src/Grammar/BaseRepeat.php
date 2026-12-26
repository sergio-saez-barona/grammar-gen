<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Code\Php\PhpCondition;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Model\Repeat;
use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;
use Ssaezba\AppSupport\Support\Facades\Log;

class BaseRepeat extends Repeat implements GrammarElementInterface
{
    use BaseElementTrait;

    private ?SyntaxItem $conditionSyntaxItem = null;

    function __construct()
    {
        parent::__construct();
    }

    public function getConditionSyntaxItem(): ?SyntaxItem
    {
        return $this->conditionSyntaxItem;
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $childSyntax = $child->computeSyntaxItem();
        if ($childSyntax->hasEmpty()) {
            Log::critical("Node inside a loop cannot be empty (loopId '{$this->getNodeId()}')");
        }

        $syntaxItem = SyntaxItem::create();
        $syntaxItem->mergeSyntaxItem($childSyntax, $this->getNodeId());
        $syntaxItem->setEmpty($this->getMin() == 0);

        // Resolve identifiers
        $syntaxItem->resolveIdentifiers($this->getGrammar()->getSyntaxTree(), $this->getNodeId());

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntaxTree()->addToNextItems($selfItem);

        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $this->createChildNextItem($child, $selfItem);
    }

    public function resolveConflicts(): void
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $child->resolveConflicts();

        // Log::info("Rule: {$this->getGrammar()->getCurrentRule()?->getName()} Node: {$this->getNodeId()}");

        // Compute condition
        $syntaxTree = $this->getGrammar()->getSyntaxTree();

        $syntaxItem = $syntaxTree->findInNodes($this->getNodeId())->getSyntax();
        $nextItem = $syntaxTree->getNextSyntax($this->getNodeId());

        // Log::info("  ITEM SYNTAX");
        // $syntaxItem->print("   ");
        // Log::info("  NEXT SYNTAX");
        // $nextItem->print("   ");

        $this->conditionSyntaxItem =
            $syntaxItem->getConditionSyntaxItem($syntaxTree, $nextItem, $this->getGrammar()->getMaxK());

        // Log::info("  COND SYNTAX");
        // $this->conditionSyntaxItem->print();
        // $expression = PhpCondition::getSyntaxCondition($this->conditionSyntaxItem);
        // Log::info( "  EXPR: " . $expression);
    }

}
