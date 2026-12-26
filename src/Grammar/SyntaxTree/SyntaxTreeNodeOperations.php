<?php

/**
 * @file SyntaxNodeOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     SyntaxNode EClass user operations implementation
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

use Ssaezba\AppSupport\Support\Facades\Log;

trait SyntaxTreeNodeOperations
{

    /* Operations */

    /**
     * Operation createNode
     * @param string $nodeId
     * @param SyntaxItem $syntax
     * @return SyntaxTreeNode
     */
    public static function createNode(string $nodeId, SyntaxItem $syntax): SyntaxTreeNode
    {
        $syntaxNode = SyntaxTreeNode::create();

        $syntaxNode->setNodeId($nodeId);
        $syntaxNode->setSyntax($syntax);

        return $syntaxNode;
    }

}

