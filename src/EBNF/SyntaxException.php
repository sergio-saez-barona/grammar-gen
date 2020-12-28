<?php


namespace IGrammar\EBNF;


class SyntaxException extends \Exception
{


    /**
     * SyntaxException constructor.
     */
    public function __construct(string $message, Position $pos, string $token, string $rule)
    {
        parent::__construct("$pos: Syntax error: {$message}." .
            "\n\tToken '{$token}' found!" .
            "\n\tCurrent rule: '{$rule}'."
        );
    }
}