<?php

namespace IGrammar\Input;

use ItiCps\Support\Facades\Log;

class BaseScanner
{
    private $tokenAlias = array(
        Token::RSTRING => Token::STRING
    );

    private $tokenTypes = array(
        Token::TOKENID => array(
            "regex" => '/^[A-Z_][A-Z0-9_]*/',
            "store" => true
        ),
        Token::IDENT => array(
            "regex" => '/^[a-zA-Z_][a-zA-Z0-9_]*/',
            "store" => true
        ),
        Token::NUMBER => array(
            "regex" => '/^(\-)?[0-9]([0-9\.]*[0-9])?/',
            "store" => true
        ),
        Token::STRING => array(
            "regex" => '/^"[^"\v]*"/',
            "store" => true
        ),
        Token::RSTRING => array(
            "regex" => '/^\'[^\'\v]*\'/',
            "store" => true
        ),
        Token::LINE_COMMENT => array(
            "regex" => '/^\/\/.*?\v/',
            "store" => false
        ),
        Token::BLOCK_COMMENT => array(
            "regex" => '/^\/[\*]+(.*?)[\*]+\//s',
            "store" => false
        ),
        Token::SYMBOL => array(
            "regex" => null,
            "store" => true
        ),
        Token::WHITESPACE => array(
            "regex" => '/^\s+/',
            "store" => false
        ),
        Token::EOL => array(
            "regex" => '/^([ ]*\v)+/',
            "store" => false
        ),
        Token::EOF => array(
            "regex" => '/^$/',
            "store" => true
        ),
    );

    private $filename = "<unknown>";

    /**
     * Analyzer constructor.
     */
    public function __construct(array $symbols)
    {
        $this->setSymbols($symbols);
    }

    public function scanFile(string $filename)
    {
        $this->filename = $filename;

        return $this->scan(file_get_contents($filename));
    }

    public function setLineComment(string $begin)
    {
        $this->tokenTypes[Token::LINE_COMMENT]["regex"] =
            '/^' . preg_quote($begin, "/") . '[^\v]*\v?' . '/';
    }

    public function setBlockComment(string $begin, string $end)
    {
        $this->tokenTypes[Token::BLOCK_COMMENT]["regex"] =
            '/^' . preg_quote($begin, "/") . '(.*?)' . preg_quote($end, "/") . '/s';
    }

    private function setSymbols(array $symbols)
    {
        $options = [];
        foreach (self::sortSymbols($symbols) as $symbol) {
            $options[] = preg_quote($symbol, "/");
        }
        $regex = '/^(' . implode("|", $options) . ')/';

        $this->tokenTypes[Token::SYMBOL]["regex"] = $regex;
    }

    public function checkIf(int $tokenType, $text)
    {
        return (preg_match($this->tokenTypes[$tokenType]['regex'], $text, $group) === 1 &&
            $group[0] == $text);
    }

    // Sort the list of provided symbols from longer to shorter to properly create the symbol's regex
    private static function sortSymbols($symbolList)
    {
        $symbols = array_combine($symbolList, array_map("strlen", $symbolList));

        arsort($symbols);

        return array_keys($symbols);
    }

    private function scan($text)
    {
        $line = 1;
        $column = 1;
        $tokens = array();

        while (!empty($text)) {
            $token = null;
            foreach ($this->tokenTypes as $tokenType => $property) {
                if (preg_match($property['regex'], $text, $group)) {
                    $pointer = strlen($group[0]);
                    $text = substr($text, $pointer);

                    $token = new Token;
                    $token->type = $tokenType;
                    $token->value = $group[0];
                    $token->line = $line;
                    $token->column = $column;

                    if (isset($this->tokenAlias[$token->type])) {
                        $token->type = $this->tokenAlias[$token->type];
                    }

                    if ($token->type == Token::STRING) {
                        $token->value = substr($token->value, 1, -1);
                    }

                    $store = $property['store'];

                    if ($store) {
                        $tokens[] = $token;
                        // Log::debug("Token {$token->line}:{$token->column}: ". Token::getName($token) . " {$token->value}" );
                    }

                    if (preg_match_all('/\R/', $group[0], $linefeeds)) {
                        $line += count($linefeeds[0]);
                        $column = 1;
                    }

                    if (preg_match('/(.*\n)?([^\n]*)$/', $group[0], $columnfeeds)) {
                        $sizeof = count($columnfeeds) - 1;
                        $column += \strlen($columnfeeds[$sizeof]);
                    }

                    break;
                }
            }

            if (is_null($token)) {
                $token = new Token;
                $token->value = $text[0];
                $token->line = $line;
                $token->column = $column;

                $this->lexicalError($token, "Illegal symbol '{$token->value}' (3)");
            }

            if ($token->type == Token::EOF) {
                break;
            }
        }

        return new Stream($this->filename, $tokens);
    }

    protected function lexicalError($token, $message)
    {
        throw new \Exception(\basename($this->filename) . ":{$token->line}:{$token->column}: Lexical error. $message.");
    }

}
