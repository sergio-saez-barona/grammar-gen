<?php


namespace IGrammar\Syntax;


use ItiCps\Support\Facades\Log;

class SyntaxItem
{
    private $tokens = [];

    public function addToken(SyntaxToken $token)
    {
        if (!isset($this->tokens[$token->getType()])) {
            $this->tokens[$token->getType()] = new TokenTypeItem($token->getType());
        }

        $this->tokens[$token->getType()]->addToken($token);
    }
}