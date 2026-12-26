<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

trait SyntaxRuleOperations
{
    /* Derived methods */

    /**
     * Returns attribute #pending
     * @return bool
     */
    public function isPending(): bool
    {
        return is_null($this->getSyntax());
    }

    /* Operations */

    /**
     * Operation createRule
     * @param string $name
     * @param string $nodeId
     * @param ?SyntaxItem $syntax
     * @return SyntaxRule
     */
    static function createRule(string $name, string $nodeId, ?SyntaxItem $syntax): SyntaxRule
    {
        $syntaxRule = SyntaxRule::create();

        $syntaxRule->setName($name);
        $syntaxRule->setNodeId($nodeId);
        if (!is_null($syntax)) {
            $syntaxRule->setSyntax($syntax);
        }

        return $syntaxRule;
    }

}

