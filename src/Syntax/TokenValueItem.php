<?php


namespace IGrammar\Syntax;


use ItiCps\Support\Facades\Log;

class TokenValueItem
{
    private string $value;

    /** @var TokenNodeItem[] $nodeItems */
    private array $nodeItems;

    /**
     * TokenValueItem constructor.
     * @param string $value
     */
    public function __construct(string $value)
    {
        $this->value = $value;
        $this->nodeItems = [];
    }

    /**
     * @return string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @return TokenNodeItem[]
     */
    public function getNodeItems(): array
    {
        return $this->nodeItems;
    }

    public function addToken(SyntaxToken $token) {
        if ($this->value != $token->getValue()) {
            Log::critical("Adding an invalid token value '{$token->getValue()}' to a value item '{$this->value}'");
        }

        if (!isset($this->nodeItems[$token->getNodeId()])) {
            $this->nodeItems[$token->getNodeId()] = new TokenNodeItem($token->getNodeId());
        }
    }

    public function __clone()
    {
        foreach ($this->nodeItems as &$value) {
            $value = clone $value;
        }
    }
}