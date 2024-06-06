<?php


namespace ItiCps\IGrammar\Syntax;

use ItiCps\Support\Facades\Log;

class TokenValueItem
{
    private string $value;

    /** @var string[][] $nodeIds */
    private array $nodeIds;

    /** @var SyntaxItem|null $next */
    private $next = null;

    /**
     * TokenValueItem constructor.
     * @param string $value
     */
    public function __construct(string $value)
    {
        $this->value = $value;
        $this->nodeIds = [];
        $this->next = null; // Empty item
    }

    /**
     * @return string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @return string[]
     */
    public function getNodeIds(): array
    {
        return $this->nodeIds;
    }

    /**
     * @return SyntaxItem|null
     */
    public function getNext(): ?SyntaxItem
    {
        return $this->next;
    }

    /**
     * @param SyntaxItem|null $next
     */
    public function setNext(?SyntaxItem $next): void
    {
        $this->next = $next;
    }

    public function addToken(SyntaxToken $token, string $ownerId = "")
    {
        if ($this->value != $token->getValue()) {
            Log::critical("Adding an invalid token value '{$token->getValue()}' to a value item '{$this->value}'");
        }

        $ownerId = ($ownerId) ?: $token->getNodeId();
        $tokenId = $token->getNodeId();
        if (!in_array($tokenId, $this->nodeIds[$ownerId] ?? [])) {
            $this->nodeIds[$ownerId][] = $tokenId;
        }
    }

    public function hasMultipleNodeIds(): bool
    {
        // This value has multiple nodes
        return (count($this->getNodeIds()) > 1);
    }
}