<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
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

