<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Input;

class Token
{
    const IDENT = 0;
    const NUMBER = 1;
    const STRING = 2;
    const RSTRING = 3;
    const SYMBOL = 4;
    const REGEXP = 5;
    const REGEXP2 = 6;
    const REGEXP3 = 7;
    const LINE_COMMENT = 8;
    const BLOCK_COMMENT = 9;
    const WHITESPACE = 10;
    const EOL = 11;
    const EOF = 12;

    // Other application specific tokens
    const TOKENID = 13;

    static public $name = [
        Token::IDENT => "IDENT",
        Token::NUMBER => "NUMBER",
        Token::STRING => "STRING",
        Token::RSTRING => "RAW-STRING",
        Token::SYMBOL => "SYMBOL",
        Token::REGEXP => "REGEXP-1",
        Token::REGEXP2 => "REGEXP-2",
        Token::REGEXP3 => "REGEXP-3",
        Token::LINE_COMMENT => "LINE-COMMENT",
        Token::BLOCK_COMMENT => "BLOCK-COMMENT",
        Token::WHITESPACE => "WHITESPACE",
        Token::EOL => "EOL",
        Token::EOF => "EOF",
        Token::TOKENID => "TOKENID",
    ];

    public $type;
    public $value;
    public $line;
    public $column;

    static public function getName($t)
    {
        if (is_object($t) && $t instanceof Token) {
            return self::$name[$t->type];
        } else if (is_integer($t) && isset(self::$name[$t])) {
            return self::$name[$t];
        } else {
            debug_print_backtrace();
            return "<UNDEF>";
        }
    }

    public function setType(string $typeName = "")
    {
        $typeName = strtoupper($typeName);
        if (($type = array_search($typeName, self::$name)) !== false) {
            $this->type = $type;
        }
    }

}
