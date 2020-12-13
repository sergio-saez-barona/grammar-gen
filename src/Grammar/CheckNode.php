<?php


namespace IGrammar\Grammar;


use IGrammar\EBNF\Token;
use DOMElement;

class CheckNode
{
    use NextNode;

    // Token type
    private $token = null;
    // Posible values. Empty sets means <any>
    private $values = [];
    private $nodes = [];

    private $terminal = false;

    /**
     * CheckItem constructor.
     * @param DOMElement[] $node
     * @param int $token
     * @param string|null $values
     */
    public function __construct(DOMElement $node = null, $token = null, $value = null)
    {
        $this->token = $token;
        $this->nodes[] = $node;
        if (!is_null($value)) {
            $this->values[] = $value;
            $this->terminal = true;
        }
    }

    /**
     * @return array
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @return bool
     */
    public function hasMultipleValues(): bool
    {
        return (count($this->values) > 1);
    }

    /**
     * @return bool
     */
    public function isTerminal(): bool
    {
        return $this->terminal;
    }

    /**
     * @param bool $terminal
     * @return CheckNode
     */
    public function setTerminal(bool $terminal): CheckNode
    {
        $this->terminal = $terminal;
        return $this;
    }

    /**
     * @param DOMElement $node
     * @param int $token
     * @param string|null $value
     * @return int|bool
     */
    public function mergeToken(DOMElement $node, int $token, string $value = null)
    {
        if ($this->token != $token) {
            // Tokens of different types cannot be merged
            return false;
        }

        if ((count($this->values) > 0 && is_null($value)) ||
            (empty($this->values) && !is_null($value))) {
            // Tokens with <any> value cannot be merged with tokens with one or more defined values
            return false;
        }

        if (!is_null($value)) {
            if (in_array($value, $this->values)) {
                // This value already exist. It returns the index to follow that path
                return array_search($value, $this->values);
            } else {
                $this->values[] = $value;
            }
            $this->terminal = true;
        }

        $this->nodes[] = $node;

        return count($this->nodes) - 1;
    }

    /**
     * @return array
     */
    public function getNodes(): array
    {
        return $this->nodes;
    }

    /**
     * @return int
     */
    public function getToken(): int
    {
        return $this->token;
    }

}