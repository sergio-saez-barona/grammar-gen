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

trait SyntaxTreeOperations
{

    /* Operations */

    /**
     * Operation getItemSyntax
     * @param string $nodeId
     * @return SyntaxItem|null
     */
    public function getItemSyntax(string $nodeId): ?SyntaxItem
    {
        return $this->findInNodes($nodeId)?->getSyntax();
    }

    /**
     * Operation getNextSyntax
     * @param string $nodeId
     * @return SyntaxItem
     */
    public function getNextSyntax(string $nodeId): SyntaxItem
    {
        $nextItem = $this->findInNextItems($nodeId);
        if (is_null($nextItem)) {
            Log::critical("Next item for '{$nodeId}' cannot be found!");
        }

        $syntaxItem = SyntaxItem::create();

        // Merge the syntax of all the references
        foreach ($nextItem->getReferences() as $reference) {
            $refSyntax = $this->getItemSyntax($reference->getNodeId());
            if (is_null($refSyntax)) {
                Log::critical("Node '{$reference->getNodeId()}' cannot be found while computing '$nodeId' next syntax!");
            }
            $syntaxItem->mergeSyntaxItem($refSyntax, $nodeId);

            // If one of the next nodes can be empty, then we need to recurse
            if ($refSyntax->hasEmpty()) {
                $nextSyntax = $this->getNextSyntax($reference->getNodeId());
                $syntaxItem->mergeSyntaxItem($nextSyntax, $nodeId);
            }
        }

        return $syntaxItem;
    }

}
