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
use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Model\Option;
use Ssaezba\AppSupport\Support\Facades\Log;

class BaseOption extends Option implements GrammarElementInterface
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
            if ($child instanceof BaseIdentifier) {
                // The option only starts with the tokens that start the rule, as if the rule could not be empty
                Log::warning("The rule '{$child->getValue()}' inside an option can be empty (optionId '{$this->getNodeId()}')");
            } else {
                Log::critical("Node inside an option cannot be empty (optionId '{$this->getNodeId()}')");
            }
        }

        $syntaxItem = SyntaxItem::create();
        $syntaxItem->mergeSyntaxItem($childSyntax, $this->getNodeId());
        $syntaxItem->setEmpty(true);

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

        // Compute condition
        $syntaxTree = $this->getGrammar()->getSyntaxTree();

        $nodeId = $this->getNodeId();
        $itemSyntax = $syntaxTree->getItemSyntax($nodeId);
        $nextSyntax = $syntaxTree->getNextSyntax($nodeId);

//        Log::info("Rule: {$this->getGrammar()->getCurrentRule()?->getName()} Node: {$this->getNodeId()}");
        $this->conditionSyntaxItem =
            $itemSyntax->getConditionSyntaxItem($syntaxTree, $nextSyntax, $this->getGrammar()->getMaxK());

//        $this->conditionSyntaxItem->print();
//        $expression = PhpCondition::getSyntaxCondition($this->conditionSyntaxItem);
//        Log::info( "  EXPR: " . $expression);

    }

}
