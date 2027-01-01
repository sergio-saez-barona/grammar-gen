<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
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

