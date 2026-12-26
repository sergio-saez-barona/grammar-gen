<?php

/**
 * @file NodeItemOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     NodeItem EClass user operations implementation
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

