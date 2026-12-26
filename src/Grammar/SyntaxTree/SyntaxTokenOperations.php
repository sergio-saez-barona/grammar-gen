<?php

/**
 * @file SyntaxTokenOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     SyntaxToken EClass user operations implementation
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

trait SyntaxTokenOperations
{

    /* Operations */

    /**
     * Operation createToken
     * @param int $type
     * @param string $value
     * @param string $nodeId
     * @return SyntaxToken
     */
    public static function createToken(int $type, string $value, string $nodeId): SyntaxToken
    {
        $syntaxToken = SyntaxToken::create();

        $syntaxToken->setType($type);
        $syntaxToken->setValue($value);
        $syntaxToken->setNodeId($nodeId);

        return $syntaxToken;
    }

}

