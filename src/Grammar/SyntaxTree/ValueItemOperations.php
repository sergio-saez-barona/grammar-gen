<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

use Ssaezba\GrammarGen\Facades\Grammar;
use Ssaezba\AppSupport\Support\Facades\Log;

trait ValueItemOperations
{
    /* Derived methods */

    /**
     * Returns reference #firstNode
     * @return NodeItem
     */
    public function getFirstNode(): NodeItem
    {
        return array_values($this->getNodeItems())[0];
    }

    /**
     * Returns attribute #multipleNodes
     * @return bool
     */
    public function hasMultipleNodes(): bool
    {
        return count($this->getNodeItems()) > 1;
    }

    /**
     * Returns reference #firstOwner
     * @return NodeOwner
     */
    public function getFirstOwner(): NodeOwner
    {
        return array_values($this->getNodeOwners())[0];
    }

    /**
     * Returns attribute #multipleOwners
     * @return bool
     */
    public function hasMultipleOwners(): bool
    {
        return count($this->getNodeOwners()) > 1;
    }

    /**
     * Returns attribute #conflict
     * @return bool
     */
    public function hasConflict(): bool
    {
        return !empty($this->getConflictingNodes());
    }

    /* Operations */

    /**
     * Operation createValue
     * @param string $value
     * @return ValueItem
     */
    public static function createValue(string $value): ValueItem
    {
        $valueItem = ValueItem::create();

        $valueItem->setValue($value);

        return $valueItem;
    }

    /**
     * Operation addNode
     */
    public function addNode(string $nodeId): void
    {
        $nodeItem = $this->findInNodeItems($nodeId);
        if (is_null($nodeItem)) {
            $nodeItem = NodeItem::createNode($nodeId);
            $this->addToNodeItems($nodeItem);
        } else {
            Log::critical("$nodeId already exist in ValueItem({$this->getValue()})");
        }
    }

    /**
     * Operation mergeValueItem
     */
    public function mergeValueItem(ValueItem $item, string $ownerId): void
    {
        foreach ($item->getNodeItems() as $newNodeItem) {
            $nodeItem = $this->findInNodeItems($newNodeItem->getNodeId());
            if (is_null($nodeItem)) {
                $nodeItem = NodeItem::createNode($newNodeItem->getNodeId());
                $this->addToNodeItems($nodeItem);
            }

            if ($ownerId) {
                $nodeOwner = $this->findInNodeOwners($ownerId);
                if (is_null($nodeOwner)) {
                    $nodeOwner = NodeOwner::createOwner($ownerId);
                    $this->addToNodeOwners($nodeOwner);
                }
                // Merging must be idempotent (identifiers are resolved until a fixed point)
                if (!in_array($nodeItem, $nodeOwner->getNodes(), true)) {
                    $nodeOwner->addToNodes($nodeItem);
                }
            }
        }
    }

    /**
     * @return array
     */
    public function getOptionSyntax(): array
    {
        /** @var SyntaxTree $syntaxTree */
        $syntaxTree = Grammar::getSyntaxTree();

        $optionSyntax = [];
        foreach ($this->getNodeOwners() as $owner) {
            $ownerId = $owner->getOwnerId();
            $optionSyntax[$ownerId] = SyntaxItem::create();
            foreach ($owner->getNodes() as $nodeItem) {
                $nodeId = $nodeItem->getNodeId();
                $nextSyntax = $syntaxTree->getNextSyntax($nodeId);
                // $nextSyntax->print(sprintf("%-15s :", $nodeId));
                $optionSyntax[$ownerId]->mergeSyntaxItem($nextSyntax, $ownerId);
                // $optionSyntax[$ownerId]->print(sprintf("%-15s >", $ownerId));
            }
        }

        return $optionSyntax;
    }

    /**
     * Operation resolveConflictingNodes
     */
    public function resolveConflictingNodes(SyntaxTree $syntaxTree, int $depth): void
    {
        // Build next item
        //   Merge all nodes with the same value
        $nextItem = SyntaxItem::create();
        foreach ($this->getNodeItems() as $nodeItem) {
            $syntax = $syntaxTree->getNextSyntax($nodeItem->getNodeId());
            $nextItem->mergeSyntaxItem($syntax, "");
        }

        // For each conflicting node build a condition syntax item
        foreach ($this->getConflictingNodes() as $nodeItem) {
            $nodeSyntax = $syntaxTree->getNextSyntax($nodeItem->getNodeId());

            $syntax = $nextItem->getConditionSyntaxItem($syntaxTree, $nodeSyntax, $depth - 1);
            if (!is_null($syntax)) {
                $nodeItem->setSyntax($syntax);
            }
        }
    }
}

