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

use IGrammar\EBNF\Type;
use ItiCps\Support\Facades\Log;

class Parser extends BaseParser
{
    const DEFAULT_META = "xis/ebnf v2.0 http://wiki.karmin.ch/ebnf/ gpl3";

    protected function init()
    {
        $this->dom = new DOMDocument();
    }

    protected function parseMainRule()
    {
        $stream = $this->getStream();

        $syntax = $this->parseSyntax();
        $this->dom->appendChild($syntax);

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
        Log::incTab();

        $stream = $this->getStream();

        /** @var \DOMNode $syntax */
        $syntax = $this->dom->createElement(Type::SYNTAX);
        $syntax->setAttribute('type', "ebnf");
        $syntax->setAttribute('meta', self::DEFAULT_META);

        while ($stream->test(Token::IDENT) && $stream->test(Token::SYMBOL, ['::=', '<', '='], 1)) {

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

        Log::decTab();
        Log::debug("END: syntax");

        return $syntax;
    }

    /**
     * @rule:
     * rule ::=
     *     IDENT '::=' expression '.' .
     */
    private function parseRule(): DOMNode
    {
        Log::debug("BEGIN: rule");
        Log::incTab();

        /** @var Stream $stream */
        $stream = $this->getStream();

        $rule = $this->dom->createElement(Type::RULE);

        $location = $this->getLocation($stream->current());

        $ruleName = $stream->expect(Token::IDENT)->value;
        $rule->setAttribute('id', $ruleName);
        $rule->setAttribute('name', $ruleName);
        $rule->setAttribute('position', $location);

        $this->parseRuleType($rule);

        $stream->expect(Token::SYMBOL, '::=');

        $expression = $this->parseExpression();
        $rule->appendChild($expression);

        $stream->expect(Token::SYMBOL, '.');

        Log::decTab();
        Log::debug("END: rule");

        return $rule;
    }

    /**
     * @rule:
     * rule_type ::=
     *     [ '<' [ '$' varname=IDENT | reference='&' | implicit='!' ]
     *       [ type=IDENT ] [ '|' alias=IDENT ] [ '=' default=IDENT ] '>' ] .
     */
    private function parseRuleType(DOMElement $rule)
    {
        Log::debug("BEGIN: rule_type");
        Log::incTab();

        /** @var Stream $stream */
        $stream = $this->getStream();

        $ruleName = $rule->getAttribute('name');

        if ($stream->check(Token::SYMBOL, '<')) {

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
                if (!$rule->hasAttribute("varname")) {
                    $rule->setAttribute('type', $ruleName);
                }
            }

            $stream->expect(Token::SYMBOL, '>');
        }

        Log::decTab();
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
        Log::incTab();

        $stream = $this->getStream();

        $choice = $this->dom->createElement(Type::CHOICE);
        $multiple = false;

        $term = $this->parseTerm();
        $choice->appendChild($term);

        while ($stream->check(Token::SYMBOL, '|')) {
            $term = $this->parseTerm();
            $choice->appendChild($term);
            $multiple = true;
        }

        Log::decTab();
        Log::debug("END: expression");

        if ($multiple) {
            return $choice;
        }

        return $choice->removeChild($choice->firstChild);
    }

    /**
     * @rule:
     * term ::=
     *     { [ IDENT '=' ] factor }+ .
     */
    private function parseTerm(): DOMNode
    {
        Log::debug("BEGIN: term");
        Log::incTab();

        $stream = $this->getStream();

        $sequence = $this->dom->createElement(Type::SEQUENCE);
        $multiple = false;

        $factor = $this->parseFactor();
        $sequence->appendChild($factor);

        while ($stream->test(Token::IDENT) || $stream->test(Token::STRING) ||
            $stream->test(Token::TOKENID) || $stream->test(Token::SYMBOL, ['[', '(', '{'])) {
            $factor = $this->parseFactor();
            $sequence->appendChild($factor);

            $multiple = true;
        }

        Log::decTab();
        Log::debug("END: term");

        if ($multiple) {
            return $sequence;
        }

        return $sequence->removeChild($sequence->firstChild);
    }

    /**
     * @rule:
     *  factor ::=
     *      IDENT |
     *      STRING |
     *      TOKENID |
     *      [ expression ] |
     *      ( expression ) |
     *      { expression }(+|*) .
     */
    private function parseFactor(): DOMNode
    {
        Log::debug("BEGIN: factor");
        Log::incTab();

        $stream = $this->getStream();

        $factor = null;

        $factorName = "";
        $checkItem = "";
        $isMultiple = false;
        if ($stream->test(Token::IDENT) && $stream->test(Token::SYMBOL, '=', 1)) {
            $factorName = $stream->expect(Token::IDENT)->value;

            $stream->expect(Token::SYMBOL, '=');

            if ($stream->check(Token::SYMBOL, '?')) {
                $checkItem = $stream->expect(Token::IDENT)->value;
            }

            if ($stream->check(Token::SYMBOL, '+')) {
                $isMultiple = true;
            }
        }

        $location = $this->getLocation($stream->current());

        if ($stream->test([Token::IDENT, Token::TOKENID, Token::STRING, Token::SYMBOL])) {
            switch ($stream->current()->type) {
                case Token::IDENT:
                    $factor = $this->dom->createElement(Type::IDENTIFIER);

                    $value = $stream->next()->value;
                    $factor->setAttribute('value', $value);
                    $factor->setAttribute('position', $location);

                    break;
                case Token::TOKENID:
                    $factor = $this->dom->createElement(Type::TOKENID);

                    $value = $stream->next()->value;
                    $factor->setAttribute('value', $value);
                    $factor->setAttribute('position', $location);

                    break;
                case Token::STRING:
                    $factor = $this->dom->createElement(Type::TERMINAL);

                    $value = $stream->next()->value;
                    $factor->setAttribute('value', $value);
                    $factor->setAttribute('position', $location);

                    break;
                case Token::SYMBOL:
                    switch ($stream->current()->value) {
                        case '[':
                            $factor = $this->dom->createElement(Type::OPTION);

                            $stream->expect(Token::SYMBOL, '[');

                            $expression = $this->parseExpression();
                            $factor->appendChild($expression);

                            $stream->expect(Token::SYMBOL, ']');

                            break;
                        case '(':
                            $factor = $this->dom->createElement(Type::GROUP);

                            $stream->expect(Token::SYMBOL, '(');

                            $expression = $this->parseExpression();
                            $factor->appendChild($expression);

                            $stream->expect(Token::SYMBOL, ')');

                            break;
                        case '{':
                            $factor = $this->dom->createElement(Type::REPEAT);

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
                    break;
            }
        } else {
            $stream->expect([Token::IDENT, Token::TOKENID, Token::STRING, Token::SYMBOL]);
        }

        if ($factorName) {
            $factor->setAttribute('name', $factorName);
            if ($isMultiple) {
                $factor->setAttribute('multiple', true);
            }
            if ($checkItem) {
                $factor->setAttribute('check', $checkItem);
            }
        }

        Log::decTab();
        Log::debug("END: factor");

        return $factor;
    }

    private function parseTokenDef(): DOMNode
    {
        Log::debug("BEGIN: tokenDef");
        Log::incTab();

        $stream = $this->getStream();

        $location = $this->getLocation($stream->current());

        $tokenName = $stream->expect(Token::IDENT)->value;

        $tokenDef = $this->dom->createElement(Type::TOKENDEF);
        $tokenDef->setAttribute('id', $tokenName);
        $tokenDef->setAttribute('name', $tokenName);
        $tokenDef->setAttribute('position', $location);

        $stream->expect(Token::SYMBOL, '=');

        $tokenValue = $stream->expect(Token::STRING)->value;

        // TODO: Crear el nodo hijo oportuno
        $tokenDef->setAttribute('value', addslashes($tokenValue));

        Log::decTab();
        Log::debug("END: tokenDef");

        return $tokenDef;
    }

}

