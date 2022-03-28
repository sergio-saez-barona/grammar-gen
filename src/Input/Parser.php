<?php
/**
 * @file Parser.php
 *
 * @author Sergio Sáez <ssaez@iti.es>
 * @author Cyber-Physical Systems Group
 * @author Instituto Tecnológico de Informática
 */

namespace IGrammar\Input;

use \DOMDocument;
use \DOMElement;
use \DOMNode;

use IGrammar\DOM\CheckGrammar;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class Parser extends BaseParser
{
    use ParserCode;

    protected function parseMainRule()
    {
        $stream = $this->getStream();

        $oldLevel = Log::setLevel(LogLevel::INFO);

        $syntax = $this->parseSyntax();
        $this->dom->appendChild($syntax);

        Log::setLevel($oldLevel);

        $stream->expect(Token::EOF);
    }

    /**
     * @rule:
     * syntax ::=
     *     { rule }* .
     */
    private function parseSyntax(): DOMNode
    {
        Log::debug("BEGIN: syntax");
        Log::incTab(LogLevel::DEBUG);

        $stream = $this->getStream();

        /** @var \DOMNode $syntax */
        $syntax = $this->dom->createElement(Type::SYNTAX);
        $syntax->setAttribute('type', "ebnf");
        $syntax->setAttribute('meta', self::$DEFAULT_META);

        while (($stream->test(Token::IDENT) && $stream->test(Token::SYMBOL, ['::=', '<'], 1)) ||
            ($stream->test(Token::TOKENID) && $stream->test(Token::SYMBOL, '=', 1))) {

            switch ($stream->look(1)->value) {
                case '::=':
                case '<':
                    $rule = $this->parseRule();
                    $syntax->appendChild($rule);
                    break;
                case '=':
                    $tokenDef = $this->parseTokenDef();
                    $syntax->appendChild($tokenDef);
                    break;
            }
        }

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: syntax");

        return $syntax;
    }

    /**
     * @rule:
     * rule ::=
     *     IDENT [ rule_type ] '::=' expression '.' .
     */
    private function parseRule(): DOMNode
    {
        Log::debug("BEGIN: rule");
        Log::incTab(LogLevel::DEBUG);

        /** @var Stream $stream */
        $stream = $this->getStream();

        $rule = $this->createNode(Type::RULE);

        $location = $this->getLocation($stream->current());

        $ruleName = $stream->expect(Token::IDENT)->value;
        $rule->setAttribute('id', $ruleName);
        $rule->setAttribute('name', $ruleName);
        $rule->setAttribute('position', $location);

        if ($stream->test(Token::SYMBOL, '<')) {
            $this->parseRuleType($rule);
        }

        $stream->expect(Token::SYMBOL, '::=');

        if ($stream->check(Token::SYMBOL, '#')) {
            $rule->setAttribute('custom', true);

            $item = $this->createNode(Type::TERMINAL);
            $item->setAttribute('value', "<TBD>");
            $item->setAttribute('position', $location);

            $rule->appendChild($item);
        } else {
            $expression = $this->parseExpression();
            $rule->appendChild($expression);
        }

        $stream->expect(Token::SYMBOL, '.');

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: rule");

        return $rule;
    }

    /**
     * @rule:
     * rule_type ::=
     *     '<' [ '$' varname=IDENT | reference='&' | implicit='!' ]
     *       [ type=IDENT ] [ '|' alias=IDENT ] [ '=' default=IDENT ] '>' .
     */
    private function parseRuleType(DOMElement $rule)
    {
        Log::debug("BEGIN: rule_type");
        Log::incTab(LogLevel::DEBUG);

        /** @var Stream $stream */
        $stream = $this->getStream();

        $ruleName = $rule->getAttribute('name');

        $stream->expect(Token::SYMBOL, '<');

        if ($stream->check(Token::SYMBOL, '$')) {
            $ruleVar = $stream->expect(Token::IDENT)->value;
            $rule->setAttribute('varname', $ruleVar);
        } elseif ($stream->check(Token::SYMBOL, '&')) {
            $rule->setAttribute('reference', true);
        } elseif ($stream->check(Token::SYMBOL, '!')) {
            $rule->setAttribute('implicit', true);
        }

        if ($stream->test(Token::IDENT)) {
            $ruleType = $stream->expect(Token::IDENT)->value;
            $rule->setAttribute('type', $ruleType);

            if ($stream->check(Token::SYMBOL, '|')) {
                if ($stream->test(Token::IDENT)) {
                    $typeAlias = $stream->expect(Token::IDENT)->value;
                } else {
                    $typeAlias = $ruleName;
                }
                $rule->setAttribute('alias', $typeAlias);
            }

            if ($stream->check(Token::SYMBOL, '=')) {
                $defaultValue = $stream->expect(Token::IDENT)->value;
                $rule->setAttribute('default', $defaultValue);
            }

        } else {
            $rule->setAttribute('type', $ruleName);
        }

        $stream->expect(Token::SYMBOL, '>');

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: rule_type");
    }

    /**
     * @rule:
     * expression ::=
     *     term { '|' term }* .
     */
    private function parseExpression(): DOMNode
    {
        Log::debug("BEGIN: expression");
        Log::incTab(LogLevel::DEBUG);

        $stream = $this->getStream();

        $choice = $this->createNode(Type::CHOICE);
        $multiple = false;

        $term = $this->parseTerm();
        $choice->appendChild($term);

        while ($stream->check(Token::SYMBOL, '|')) {
            $term = $this->parseTerm();
            $choice->appendChild($term);
            $multiple = true;
        }

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: expression");

        if ($multiple) {
            return $choice;
        }

        return $choice->removeChild($choice->firstChild);
    }

    /**
     * @rule:
     * term ::=
     *     { factor }+ .
     */
    private function parseTerm(): DOMNode
    {
        Log::debug("BEGIN: term");
        Log::incTab(LogLevel::DEBUG);

        $stream = $this->getStream();

        $sequence = $this->createNode(Type::SEQUENCE);
        $multiple = false;

        $factor = $this->parseFactor();
        $sequence->appendChild($factor);

        while ($stream->test(Token::IDENT) || $stream->test(Token::STRING) ||
            $stream->test(Token::TOKENID) || $stream->test(Token::SYMBOL, ['[', '(', '{'])) {
            $factor = $this->parseFactor();
            $sequence->appendChild($factor);

            $multiple = true;
        }

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: term");

        if ($multiple) {
            return $sequence;
        }

        return $sequence->removeChild($sequence->firstChild);
    }

    /**
     * @rule:
     *  factor ::=
     *      item |
     *      [ expression ] |
     *      ( expression ) |
     *      { expression }(+|*) .
     */
    private function parseFactor(): DOMNode
    {
        Log::debug("BEGIN: factor");
        Log::incTab(LogLevel::DEBUG);

        $stream = $this->getStream();

        $factor = null;

        if ($stream->test([Token::IDENT, Token::TOKENID, Token::STRING])) {
            $factor = $this->parseItem();
        } elseif ($stream->test(Token::SYMBOL)) {
            switch ($stream->current()->value) {
                case '[':
                    $factor = $this->createNode(Type::OPTION);

                    $stream->expect(Token::SYMBOL, '[');

                    $expression = $this->parseExpression();
                    $factor->appendChild($expression);

                    $stream->expect(Token::SYMBOL, ']');

                    break;
                case '(':
                    $factor = $this->createNode(Type::GROUP);

                    $stream->expect(Token::SYMBOL, '(');

                    $expression = $this->parseExpression();
                    $factor->appendChild($expression);

                    $stream->expect(Token::SYMBOL, ')');

                    break;
                case '{':
                    $factor = $this->createNode(Type::REPEAT);

                    $stream->expect(Token::SYMBOL, '{');

                    $expression = $this->parseExpression();
                    $factor->appendChild($expression);

                    $stream->expect(Token::SYMBOL, '}');

                    switch ($stream->expect(Token::SYMBOL, ['+', '*'])->value) {
                        case '+':
                            $factor->setAttribute('min', 1);
                            break;
                        case '*':
                            $factor->setAttribute('min', 0);
                            break;
                    }
                    break;
                default:
                    $stream->expect(Token::SYMBOL, ['[', '(', '{']);
            }
        } else {
            $stream->expect([Token::IDENT, Token::TOKENID, Token::STRING, Token::SYMBOL]);
        }

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: factor");

        return $factor;
    }

    /**
     * @rule:
     *  item ::=
     *      [ IDENT '=' [ '?' IDENT ] ['+'] ] ( IDENT | STRING | TOKENID ) .
     */
    private function parseItem(): DOMNode
    {
        Log::debug("BEGIN: item");
        Log::incTab(LogLevel::DEBUG);

        $stream = $this->getStream();

        $itemName = "";
        $checkItem = "";
        $isMultiple = false;
        if ($stream->test(Token::IDENT) && $stream->test(Token::SYMBOL, '=', 1)) {
            $itemName = $stream->expect(Token::IDENT)->value;

            $stream->expect(Token::SYMBOL, '=');

            if ($stream->check(Token::SYMBOL, '?')) {
                $checkItem = $stream->expect(Token::IDENT)->value;

                $stream->expect(Token::SYMBOL, '+');
                $isMultiple = true;
            } elseif ($stream->check(Token::SYMBOL, '+')) {
                $isMultiple = true;
            }
        }

        $location = $this->getLocation($stream->current());

        switch ($stream->current()->type) {
            case Token::IDENT:
                $item = $this->createNode(Type::IDENTIFIER);

                $value = $stream->next()->value;
                $item->setAttribute('value', $value);
                $item->setAttribute('position', $location);

                break;
            case Token::TOKENID:
                $item = $this->createNode(Type::TOKENID);

                $value = $stream->next()->value;
                $item->setAttribute('value', $value);
                $item->setAttribute('position', $location);

                break;
            case Token::STRING:
                $item = $this->createNode(Type::TERMINAL);

                $value = $stream->next()->value;
                $item->setAttribute('value', $value);
                $item->setAttribute('position', $location);

                break;
            default:
                $stream->expect([Token::IDENT, Token::TOKENID, Token::STRING]);
        }

        if ($itemName) {
            $item->setAttribute('name', $itemName);
            if ($isMultiple) {
                $item->setAttribute('multiple', true);
                if ($checkItem) {
                    $item->setAttribute('check', $checkItem);
                }
            }
        }

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: item");

        return $item;
    }

    private function parseTokenDef(): DOMNode
    {
        Log::debug("BEGIN: tokenDef");
        Log::incTab(LogLevel::DEBUG);

        $stream = $this->getStream();

        $location = $this->getLocation($stream->current());

        $token = $stream->expect(Token::TOKENID);
        $tokenName = $token->value;

        if (CheckGrammar::checkInternalToken($tokenName)) {
            $this->syntaxError($token, "Token name '$tokenName' is reserved and cannot be redefined!");
        }

        $tokenDef = $this->createNode(Type::TOKENDEF);
        $tokenDef->setAttribute('id', $tokenName);
        $tokenDef->setAttribute('name', $tokenName);
        $tokenDef->setAttribute('position', $location);

        $stream->expect(Token::SYMBOL, '=');

        $tokenValue = $stream->expect([Token::STRING, Token::REGEXP])->value;
        $tokenDef->setAttribute('value', $tokenValue);

        if ($stream->test(Token::IDENT)) {
            $tokenModifier = $stream->expect(Token::IDENT)->value;
            $tokenDef->setAttribute('modifier', $tokenModifier);
        }

        $stream->expect(Token::SYMBOL, '.');

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END: tokenDef");

        return $tokenDef;
    }

}

