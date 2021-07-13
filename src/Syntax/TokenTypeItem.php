<?php


namespace IGrammar\Syntax;


use ItiCps\Support\Facades\Log;

class TokenTypeItem
{
    const TOKENID = "TOKENID";
    const KEYWORD = "KEYWORD";
    const SYMBOL = "SYMBOL";
    const EOF = "EOF";

    private string $type;

    /** @var TokenValueItem[] $valueItems */
    private array $valueItems;

    /**
     * TokenTypeItem constructor.
     * @param string $type
     */
    public function __construct(string $type)
    {
        $this->type = $type;
        $this->valueItems = [];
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
    public function getValueItems(): array
    {
        return $this->valueItems;
    }

    public function hasMultipleValues(): bool
    {
        return count($this->valueItems) > 1;
    }

    public function addToken(SyntaxToken $token, string $ownerId = "")
    {
        if ($this->type != $token->getType()) {
            Log::critical("Adding an invalid token type '{$token->getType()}' to a token item '{$this->type}'");
        }

        if (!isset($this->valueItems[$token->getValue()])) {
            $this->valueItems[$token->getValue()] = new TokenValueItem($token->getValue());
        }

        $this->valueItems[$token->getValue()]->addToken($token, $ownerId);
    }

    public function __clone()
    {
        foreach ($this->valueItems as &$value) {
            $value = clone $value;
        }
    }

}