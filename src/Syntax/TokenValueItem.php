<?php


namespace IGrammar\Syntax;


use ItiCps\Support\Facades\Log;

class TokenValueItem
{
    private string $value;

    /** @var TokenNodeItem[] $nodes */
    private $nodes = [];

    /**
     * TokenValueItem constructor.
     * @param string $value
     */
    public function __construct(string $value)
    {
        $this->value = $value;
        $this->nodes = [];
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
    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function addToken(SyntaxToken $token) {
        if ($this->value != $token->getValue()) {
            Log::critical("Adding an invalid token value '{$token->getValue()}' to a value item '{$this->value}'");
        }

        if (!isset($this->nodes[$token->getNodeId()])) {
            $this->nodes[$token->getNodeId()] = new TokenNodeItem($token->getNodeId());
        }
    }
}