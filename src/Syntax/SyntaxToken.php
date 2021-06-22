<?php


namespace IGrammar\Syntax;


class SyntaxToken
{
    private string $type;
    private string $value;
    private string $nodeId;

    /**
     * SyntaxToken constructor.
     * @param string $type
     * @param string $value
     * @param string $nodeId
     */
    public function __construct(string $type, string $value, \DOMElement $node)
    {
        $this->type = $type;
        $this->value = $value;
        $this->nodeId = $node->getAttribute("nodeId");
    }

    /**
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @return string
     */
    public function getNodeId(): string
    {
        return $this->nodeId;
    }

}