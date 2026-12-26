<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

trait NodeItemOperations
{

    /* Operations */

    /**
     * Operation createNode
     * @param string $nodeId
     * @return NodeItem
     */
    public static function createNode(string $nodeId): NodeItem
    {
        $nodeItem = NodeItem::create();

        $nodeItem->setNodeId($nodeId);

        return $nodeItem;
    }

}

