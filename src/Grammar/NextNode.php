<?php

namespace IGrammar\Grammar;

use DOMElement;

trait NextNode
{
    /** @var CheckToken $root */
    protected $children = [];

    /**
     * @param DOMElement $node
     * @param int $token
     * @param string|null $value
     * @return CheckToken
     */
    public function mergeNextNode(DOMElement $node, int $token, string $value = null): CheckToken
    {
        if (!empty($this->children)) {
            /** @var CheckToken $child */
            foreach ($this->children as &$child) {
                $index = $child->mergeToken($node, $token, $value);
                if ($index !== false) {
                    return $child;
                }
            }
        }

        $child = new CheckToken($node, $token, $value);
        $this->children[] = $child;

        return $child;
    }

    /**
     * @return array
     */
    public function getNextNodes(): array
    {
        return $this->children;
    }

    public function hasMultipleNodes(): bool
    {
        return count($this->children) > 1;
    }

    /**
     * @param CheckToken[] $child
     */
    public function setNextNodes(array $child)
    {
        $this->children = $child;
    }

}