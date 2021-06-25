<?php


namespace IGrammar\Syntax;


class TokenNodeItem
{
    private string $nodeId;

    /** @var SyntaxItem|null $next */
    private $next = null;

    /**
     * TokenNodeItem constructor.
     * @param string $nodeId
     */
    public function __construct(string $nodeId)
    {
        $this->nodeId = $nodeId;
        $this->next = null;
    }

    /**
     * @return string
     */
    public function getNodeId(): string
    {
        return $this->nodeId;
    }

    /**
     * @return SyntaxItem|null
     */
    public function getNext() : ?SyntaxItem
    {
        return $this->next;
    }

    /**
     * @param SyntaxItem|null $next
     */
    public function setNext(?SyntaxItem $next)
    {
        $this->next = $next;
    }

    public function addToken(SyntaxToken $token) {
        if (is_null($this->next)) {
            $this->next = new SyntaxItem();
        }

        $this->next->addToken($token);
    }
}