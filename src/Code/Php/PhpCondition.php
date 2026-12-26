<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TypeItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\ValueItem;

class PhpCondition
{
    public static function getSyntaxCondition(SyntaxItem $conditionSyntax, int $lookahead = 0): string
    {
        $or_l = [];
        foreach ($conditionSyntax->getTypeItems() as $typeItem) {
            $cond_l = self::getTypeCondition($typeItem, $lookahead);
            $or_l = array_merge($or_l, $cond_l);
        }

        if (count($or_l) > 1) {
            $expression = "((" . implode(") or\n(", $or_l) . "))";
        } else {
            $expression = $or_l[0];
        }

        return $expression;
    }

    private static function getTypeCondition(TypeItem $typeItem, int $lookahead): array
    {
        $cond_l = [];

        // Values without conflict
        $expression = self::getValueSingleCondition($typeItem, $lookahead);
        if ($expression) {
            $cond_l[] = $expression;
        }

        // Values with conflicting nodes
        foreach ($typeItem->getValueItems() as $valueItem) {
            if ($valueItem->hasConflict()) {
                $cond_l[] = self::getValueNestedCondition($typeItem, $valueItem, $lookahead);
            }
        }

        return $cond_l;
    }

    private static function getValueSingleCondition(TypeItem $typeItem, int $lookahead): string
    {
        $value_l = [];
        foreach ($typeItem->getValueItems() as $valueItem) {
            if (!$valueItem->hasConflict()) {
                $value_l[] = PhpHelper::convertValue($typeItem, $valueItem);
            }
        }

        switch (count($value_l)) {
            case 0:
                return "";
            case 1:
                $testStr = $value_l[0];
                break;
            default:
                $testStr = "[" . implode(", ", $value_l) . "]";
        }

        return PhpHelper::getTestExpression($typeItem, $testStr, $lookahead);
    }

    private static function getValueNestedCondition(TypeItem $typeItem, ValueItem $valueItem, int $lookahead): string
    {
        $testStr = PhpHelper::convertValue($typeItem, $valueItem);

        $expression = PhpHelper::getTestExpression($typeItem, $testStr, $lookahead);

        $or_l = [];
        foreach ($valueItem->getConflictingNodes() as $conflictingNode) {
            $cond = self::getSyntaxCondition($conflictingNode->getSyntax(), $lookahead + 1);
            if (!in_array($cond, $or_l)) {
                $or_l[] = $cond;
            }
        }

        if (count($or_l) > 1) {
            $nested = "((" . implode(") or\n(", $or_l) . "))";
        } else {
            $nested = $or_l[0];
        }

        return "$expression and $nested";
    }

}