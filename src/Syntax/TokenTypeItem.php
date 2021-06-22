<?php


namespace IGrammar\Syntax;


use ItiCps\Support\Facades\Log;

class TokenTypeItem
{
    private string $type;

    /** @var TokenValueItem[] $values */
    private $values = [];

    /**
     * TokenTypeItem constructor.
     * @param string $type
     */
    public function __construct(string $type)
    {
        $this->type = $type;
        $this->values = [];
    }

    /**
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return TokenValueItem[]
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function addToken(SyntaxToken $token)
    {
        if ($this->type != $token->getType()) {
            Log::critical("Adding an invalid token type '{$token->getType()}' to a token item '{$this->type}'");
        }

        if (!isset($this->values[$token->getValue()])) {
            $this->values[$token->getValue()] = new TokenValueItem($token->getValue());
        }

        $this->values[$token->getValue()]->addToken($token);
    }
}