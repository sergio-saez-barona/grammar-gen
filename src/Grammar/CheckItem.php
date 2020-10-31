<?php


namespace IGrammar\Grammar;

use DOMElement;
use ItiCps\Support\Facades\Log;

class CheckItem
{
    /** @var DOMElement[] $node */
    private $nodes;

    /* It could be a single token or a list of tokens */
    private $tokens = null;
    /* It could be a single value or a list of values */
    private $values = null;

    /* It indicates if the tokens/values that have been added are a valid combination */
    private $valid = true;

    /**
     * CheckItem constructor.
     * @param DOMElement[] $nodes
     * @param string $tokens
     * @param string|null $values
     */
    public function __construct(DOMElement $node, $token, $value = null)
    {
        $this->nodes = $node;
        $this->tokens = $token;
        $this->values = $value;
    }

    public function hasMultipleTokens()
    {
        return (is_array($this->tokens) && count($this->tokens) > 1);
    }

    public function hasMultipleValues()
    {
        return (is_array($this->values) && count($this->values) > 1);
    }

    /**
     * If there are more than one token, it returns them.
     * null otherwose
     * @return mixed
     */
    public function getTokens()
    {
        if ($this->hasMultipleTokens()) {
            return $this->tokens;
        } else {
            return null;
        }
    }

    /**
     * If there is only one token, it returns it.
     * null otherwise
     * @return mixed
     */
    public function getToken()
    {
        if (!$this->hasMultipleTokens()) {
            return $this->tokens;
        } else {
            return null;
        }
    }

    /**
     * If there are more than one node, it returns them.
     * null otherwose
     * @return mixed
     */
    public function getNodes()
    {
        if (is_array($this->nodes)) {
            return $this->nodes;
        } else {
            return null;
        }
    }

    /**
     * If there is only one node, it returns it.
     * null otherwise
     * @return mixed
     */
    public function getNode()
    {
        if (!is_array($this->nodes)) {
            return $this->nodes;
        } else {
            return null;
        }
    }

    /**
     * If there are more than one value, it returns them.
     * null otherwose
     * @return mixed
     */
    public function getValues()
    {
        if ($this->hasMultipleValues()) {
            return $this->values;
        } else {
            return null;
        }
    }

    /**
     * If there is only one value, it returns it.
     * null otherwise
     * @return mixed
     */
    public function getValue()
    {
        if (!$this->hasMultipleValues()) {
            return $this->values;
        } else {
            return null;
        }
    }

    /**
     * @return bool
     */
    public function isValid()
    {
        return $this->valid;
    }

    /**
     * @param bool $valid
     * @return CheckItem
     */
    public function setValid(bool $valid): CheckItem
    {
        $this->valid = $valid;
        return $this;
    }

    /**
     * @return bool
     */
    public function isTerminal()
    {
        return (!is_null($this->values) or $this->hasMultipleTokens());
    }

    public function addToken(DOMElement $node, $token): CheckItem
    {
        // The list of nodes is always complete although the item gets invalid
        $this->nodes = (array)$this->nodes;
        $this->nodes[] = $node;

        if ($this->hasMultipleTokens()) {
            if (in_array($token, $this->tokens)) {
                // You cannot add another identical token
                Log::error("[1] addToken($token) " . $this->status());
                $this->valid = false;
            } else {
                $this->tokens[] = $token;
            }
        } else {
            if (is_null($this->values)) {
                if ($this->tokens != $token) {
                    $this->tokens = [$this->tokens, $token];
                // } else {
                    // You cannot add a second identical token
                    // Log::info("[2] addToken($token) " . $this->status());
                    // $this->valid = false;
                }
            } else {
                // If you already have values, you cannot add a single token
                Log::error("[3] addToken($token) " . $this->status());
                $this->valid = false;
            }
        }

        return $this;
    }

    public function addValue(DOMElement $node, $token, $value = null): CheckItem
    {
        if (is_null($value)) {
            return $this->addToken($node, $token);
        }

        // The list of nodes is always complete although the item gets invalid
        $this->nodes = (array)$this->nodes;
        $this->nodes[] = $node;

        if ($this->hasMultipleTokens() or // You cannot add values with multiple tokens
            $this->tokens != $token or // or add a value with a different token
            is_null($this->values)) {  // or add a value if the previous token does not have a value
            Log::error("[1] addValue($token, $value) " . $this->status());
            $this->valid = false;
        } else {
            if ($this->hasMultipleValues()) {
                if (!in_array($value, $this->values)) {
                    $this->values[] = $value;
                // } else {
                    // You cannot add another identical value
                    // Log::error("[2] addValue($token, $value) " . $this->status());
                    // $this->valid = false;
                }
            } elseif ($this->values != $value) {
                $this->values = [$this->values, $value];
            } else {
                // You cannot add a second identical value
                Log::error("[3] addValue($token, $value) " . $this->status());
                // $this->valid = false;
            }
        }

        return $this;
    }

    public function addItem(CheckItem $item): CheckItem
    {
        if (!$item->isValid()) {
            $this->setValid(false);
        }

        if ($item->hasMultipleTokens()) {
            $nodes = $item->getNodes();
            $tokens = $item->getTokens();

            $i = 0;
            foreach ($tokens as $token) {
                $this->addToken($nodes[$i], $token);
                $i++;
            }
        } elseif ($item->hasMultipleValues()) {
            $nodes = $item->getNodes();
            $token = $item->getToken();
            $values = $item->getValues();

            $i = 0;
            foreach ($values as $value) {
                $this->addValue($nodes[$i], $token, $value);
                $i++;
            }
        } else {
            $node = $item->getNode();
            $token = $item->getToken();
            $value = $item->getValue();

            $this->addValue($node, $token, $value);
        }

        return $this;
    }

    private function status()
    {
        $status = "[";

        $status .= gettype($this->nodes);
        $status .= " ";
        $status .= (is_array($this->tokens)) ? "(".count($this->tokens) .")" : "<{$this->tokens}>";
        $status .= " ";
        $status .= (is_array($this->values)) ? "(".count($this->values) .")" : "<{$this->values}>";

        $status .= ($this->isTerminal()) ? " T" : " N";

        $status .= "]";

        return $status;
    }


}