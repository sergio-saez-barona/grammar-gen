<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

use Ssaezba\AppSupport\Support\Facades\Log;

trait NextItemOperations
{
    /* Operations */

    /**
     * Operation createNext
     * @param string $nodeId
     * @return NextItem
     */
    static function createNext(string $nodeId): NextItem
    {
        $nextItem = NextItem::create();
        $nextItem->setNodeId($nodeId);

        return $nextItem;
    }

    /**
     * Operation addReference
     */
    function addReference(string $nodeId): void
    {
        $nodeRef = NodeReference::create();
        $nodeRef->setNodeId($nodeId);

        $this->addToReferences($nodeRef);
    }

    /**
     * Operation addAlias
     */
    function addAlias(string $nodeId): void
    {
        $nodeRef = NodeReference::create();
        $nodeRef->setNodeId($nodeId);

        $this->addToAliases($nodeRef);
    }

    /**
     * Operation mergeNextItem
     */
    function mergeNextItem(NextItem $nextItem): void
    {
        foreach ($nextItem->getReferences() as $reference) {
            $this->addReference($reference->getNodeId());
        }

        foreach ($nextItem->getAliases() as $alias) {
            $this->addAlias($alias->getNodeId());
        }
    }

    public function print(): void
    {
        if ($this->getReferences()) {
            Log::info("  references:");
            foreach ($this->getReferences() as $reference) {
                Log::info("    - {$reference->getNodeId()}");
            }
        }

        if ($this->getAliases()) {
            Log::info("  aliases:");
            foreach ($this->getAliases() as $alias) {
                Log::info("    - {$alias->getNodeId()}");
            }
        }
    }

}

