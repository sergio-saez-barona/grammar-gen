<?php


namespace IGrammar\Grammar;

use DOMElement;

class CheckValue
{
    /** @var string|null $value */
    private $value;
    /** @var DOMElement $node */
    private $node;
    /** @var DOMElement $node */
    private $referenceNode;
    /** @var SyntaxItem $children */
    private $children = null;

    /**
     * CheckValue constructor.
     * @param DOMElement $node
     * @param string|null $value
     */
    public function __construct(DOMElement $node, string $value = null)
    {
        $this->value = $value;
        $this->node = $node;
        $this->children = new SyntaxItem();
    }

    /**
     * @return string|null
     */
    public function getValue(): ?string
    {
        return $this->value;
    }

    public function isNull(): bool
    {
        return is_null($this->value);
    }

    /**
     * @return DOMElement
     */
    public function getNode(): DOMElement
    {
        return $this->node;
    }

    /**
     * @return SyntaxItem
     */
    public function getChildren(): SyntaxItem
    {
        return $this->children;
    }

    public function hasChildren() {
        return $this->children->childrenSize() > 0;
    }

    public function addToken(CheckToken $newToken) {
        $this->children->mergeToken($newToken);
    }

    /**
     * @return DOMElement
     */
    public function getReferenceNode(): DOMElement
    {
        return $this->referenceNode;
    }

    /**
     * @param DOMElement $referenceNode
     * @return CheckValue
     */
    public function setReferenceNode(DOMElement $referenceNode): CheckValue
    {
        $this->referenceNode = $referenceNode;

        $this->children->setReferenceNode($referenceNode);

        return $this;
    }
}