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

    public function parseMainRule()
    {
        $stream = $this->getStream();

        $syntax = $this->parseSyntax();
        $this->dom->appendChild($syntax);

        $stream->expect(Token::EOF);
    }

    /**** PARSER RULES ************************/

    /*
     * @rule:
     * syntax ::=
     *     { rule }* .
     */
    public function parseSyntax(): DOMNode
    {
        Log::debug("BEGIN: syntax");
        Log::incTab();

        $stream = $this->getStream();

        /** @var \DOMNode $syntax */
        $syntax = $this->dom->createElement(Type::SYNTAX);
        $syntax->setAttribute('type', "ebnf");
        $syntax->setAttribute('meta', self::DEFAULT_META);

        while ($stream->test(Token::IDENT) && $stream->test(Token::SYMBOL, '::=', 1)) {
            $rule = $this->parseRule();
            $syntax->appendChild($rule);
        }

        Log::decTab();
        Log::debug("END: syntax");

        return $syntax;
    }

    /*
     * @rule:
     * rule ::=
     *     IDENT '::=' expression '.' .
     */
    public function parseRule(): DOMNode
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

        $stream->expect(Token::SYMBOL, '::=');

        $expression = $this->parseExpression();
        $rule->appendChild($expression);

        $stream->expect(Token::SYMBOL, '.');

        Log::decTab();
        Log::debug("END: rule");

        return $rule;
    }

    /*
     * @rule:
     * expression ::=
     *     term { '|' term }* .
     */
    public function parseExpression(): DOMNode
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

    /*
     * @rule:
     * term ::=
     *     { [ IDENT '=' ] factor }+ .
     */
    public function parseTerm(): DOMNode
    {
        Log::debug("BEGIN: term");
        Log::incTab();

        $stream = $this->getStream();

        $sequence = $this->dom->createElement(Type::SEQUENCE);
        $multiple = false;

        $factor = $this->parseFactor();
        $sequence->appendChild($factor);

        while ($stream->test(Token::IDENT) || $stream->test(Token::STRING) ||
            $stream->test(Token::SYMBOL, ['[', '(', '{'])) {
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


    public function parseFactor(): DOMNode
    {
        Log::debug("BEGIN: factor");
        Log::incTab();

        $stream = $this->getStream();

        $factor = null;

        $factorName = "";
        if ($stream->test(Token::IDENT) && $stream->test(Token::SYMBOL, '=', 1)) {
            $factorName = $stream->expect(Token::IDENT)->value;

            $stream->expect(Token::SYMBOL, '=');
        }

        $location = $this->getLocation($stream->current());

        if ($stream->test([Token::IDENT, Token::STRING, Token::RSTRING, Token::SYMBOL])) {
            switch ($stream->current()->type) {
                case Token::IDENT:
                    $factor = $this->dom->createElement(Type::IDENTIFIER);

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
            $stream->expect([Token::IDENT, Token::STRING, Token::SYMBOL]);
        }

        if ($factorName) {
            $factor->setAttribute('name', $factorName);
        }

        Log::decTab();
        Log::debug("END: factor");

        return $factor;
    }

    protected function init()
    {
        $this->dom = new DOMDocument();
    }

}

