<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TokenType;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TypeItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\ValueItem;
use Ssaezba\GrammarGen\Model\SyntaxItem;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\AppSupport\Utilities\Str;

class PhpHelper
{
    static array $plural = array(
        '/(quiz)$/i' => "$1zes",
        '/^(ox)$/i' => "$1en",
        '/([m|l])ouse$/i' => "$1ice",
        '/(matr|vert|ind)ix|ex$/i' => "$1ices",
        '/(x|ch|ss|sh)$/i' => "$1es",
        '/([^aeiouy]|qu)y$/i' => "$1ies",
        '/(hive)$/i' => "$1s",
        '/(?:([^f])fe|([lr])f)$/i' => "$1$2ves",
        '/(shea|lea|loa|thie)f$/i' => "$1ves",
        '/sis$/i' => "ses",
        '/([ti])um$/i' => "$1a",
        '/(tomat|potat|ech|her|vet)o$/i' => "$1oes",
        '/(bu)s$/i' => "$1ses",
        '/(alias)$/i' => "$1es",
        '/(octop)us$/i' => "$1i",
        '/(ax|test)is$/i' => "$1es",
        '/(us)$/i' => "$1es",
        '/s$/i' => "s",
        '/$/' => "s"
    );

    static array $irregular = array(
        'move' => 'moves',
        'foot' => 'feet',
        'goose' => 'geese',
        'sex' => 'sexes',
        'child' => 'children',
        'man' => 'men',
        'woman' => 'women',
        'tooth' => 'teeth',
        'person' => 'people',
        'valve' => 'valves'
    );

    static array $uncountable = array(
        'sheep',
        'fish',
        'deer',
        'series',
        'species',
        'money',
        'rice',
        'information',
        'equipment'
    );

    public static function addAssignCode(TextBlock $code, PhpRule $rule, SyntaxItem $item): void
    {
        $name = $item->getName();
        if ($name && !$rule->isVoid() && !$rule->hasBuiltInType() && !$rule->isImplicit()) {
            $varName = self::identToVar($name);
            if ($item->isMultiple()) {
                if ($item->getCheck()) {
                    $index = self::identToType($item->getCheck());
                    $cond = "!is_null(\${$rule->getRuleVariable()}->findIn" .
                        self::identToMemberSuffix(self::nameToPlural($name)) . "(\${$varName}->get{$index}()))";
                    $then = $code->addIf($cond);
                    $then->addText("\$this->uniquenessError(\${$varName}, \"" . self::nameToPlural(lcfirst($name)) . "\", \${$varName}->get{$index}());");
                }
                $methodName = "addTo" . self::identToMemberSuffix(self::nameToPlural($name));
            } else {
                $methodName = "set" . self::identToMemberSuffix($name);
            }

            $codeText = "\${$rule->getRuleVariable()}->{$methodName}(\${$varName})";
            $code->addSentence($codeText);
        }
    }

    public static function addNameCode(TextBlock $code, PhpRule $rule, SyntaxItem $item): void
    {
        $name = $item->getName();
        if ($name && $rule->hasBuiltInType()) {
            $varName = $rule->getRuleVariable();

            switch ($rule->getType()) {
                case "int":
                    if ($rule->getAlias()) {
                        $nameValue = self::identToType($name);
                        $code->addSentence("\${$varName} = " .
                            PhpHelper::identToType($rule->getAlias()) . "::{$nameValue}");
                    }
                    break;
                case "bool":
                    // getName() of the elements returns the name in StudlyCase ("True")
                    $nameValue = strtolower($name);
                    if ($rule->getAlias()) {
                        $nameValue = self::identToType($name);
                        $code->addSentence("\${$varName} = " .
                            PhpHelper::identToType($rule->getAlias()) . "::{$nameValue}");
                    } elseif (in_array($nameValue, ["true", "false"])) {
                        $code->addSentence("\${$varName} = {$nameValue}");
                    }
                    break;
                default:
                    Log::error("Not implemented type '{$rule->getType()}'");
                    $code->addText("// {$rule->getType()}");
            }
        }
    }

    public static function identToType(string $ident): string
    {
        return Str::studly($ident);
    }

    public static function identToMemberSuffix(string $ident): string
    {
        return Str::studly($ident);
    }

    public static function identToMember(string $ident): string
    {
        return Str::camel($ident);
    }

    public static function identToVar(string $ident): string
    {
        return "_" . Str::camel($ident);
    }

    public static function nameToPlural(string $name): string
    {
        // Copiado de https://gist.github.com/tbrianjones/ba0460cc1d55f357e00b

        // save some time in the case that singular and plural are the same
        if (in_array(strtolower($name), self::$uncountable))
            return $name;

        // check for irregular singular forms, simplified
        if (isset(self::$irregular[$name])) {
            return self::$irregular[$name];
        }

        // check for matches using regular expressions
        foreach (self::$plural as $pattern => $result) {
            if (preg_match($pattern, $name))
                return preg_replace($pattern, $result, $name);
        }

        return $name;
    }

    public static function convertType(TypeItem $typeItem): string
    {
        return match ($typeItem->getType()) {
            TokenType::Keyword => "Token::IDENT",
            TokenType::Symbol => "Token::SYMBOL",
            TokenType::Token => "Token::TOKENID",
            default => "<Type::{$typeItem->getType()}>",
        };
    }

    /**
     * Escapes a text to be written inside a single-quoted PHP string (without the quotes).
     * A backslash is only special before another backslash, a quote or the end of the string,
     * so the usual regular expressions (\d, \w...) are not changed.
     */
    public static function escapeSingleQuoted(string $text): string
    {
        $text = preg_replace('/\\\\(?=[\\\\\']|$)/', '\\\\\\\\', $text);
        return str_replace("'", "\\'", $text);
    }

    /**
     * Escapes a text to be written inside a double-quoted PHP string (without the quotes)
     */
    public static function escapeDoubleQuoted(string $text): string
    {
        return addcslashes($text, '"\\$');
    }

    public static function convertValue(TypeItem $typeItem, ValueItem $value): string
    {
        return match ($typeItem->getType()) {
            TokenType::Keyword => "Keywords::K_" . strtoupper($value->getValue()),
            TokenType::Symbol => "'" . self::escapeSingleQuoted($value->getValue()) . "'",
            TokenType::Token => "Token::{$value->getValue()}",
            default => "<Value::{$value->getValue()}>",
        };
    }

    public static function getTestExpression(TypeItem $typeItem, string $testStr, int $lookahead): string
    {
        if ($typeItem->getType() == TokenType::Token) {
            $lookStr = ($lookahead > 0) ? ", null, {$lookahead}" : "";
        } else {
            $testStr = self::convertType($typeItem) . ", $testStr";
            $lookStr = ($lookahead > 0) ? ", {$lookahead}" : "";
        }
        $expression = "\$stream->test({$testStr}{$lookStr})";

        return $expression;
    }

}