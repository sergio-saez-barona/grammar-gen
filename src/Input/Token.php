<?php

namespace IGrammar\Input;

class Token
{
    const IDENT = 0;
    const NUMBER = 1;
    const STRING = 2;
    const RSTRING = 3;
    const SYMBOL = 4;
    const LINE_COMMENT = 5;
    const BLOCK_COMMENT = 6;
    const WHITESPACE = 7;
    const EOL = 8;
    const EOF = 9;
    const EMPTY = 10;

    // Other application specific tokens
    const TOKENID = 11;

    static private $name = [
        Token::IDENT => "IDENT",
        Token::NUMBER => "NUMBER",
        Token::STRING => "STRING",
        Token::RSTRING => "RAW-STRING",
        Token::SYMBOL => "SYMBOL",
        Token::LINE_COMMENT => "LINE-COMMENT",
        Token::BLOCK_COMMENT => "BLOCK-COMMENT",
        Token::WHITESPACE => "WHITESPACE",
        Token::EOL => "EOL",
        Token::EOF => "EOF",
        Token::EMPTY => "EMPTY",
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
