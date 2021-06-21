<?php


namespace IGrammar\Grammar;

use IGrammar\EBNF\Token;
use DOMElement;
use ItiCps\Support\Facades\Log;

class CheckToken
{
    // Token type
    private $token = null;
    private $values = [];

    /**
     * CheckItem constructor.
     * @param DOMElement $node
     * @param string $token
     * @param string|null $value
     */
    public function __construct(DOMElement $node, string $token, ?string $value = null)
    {
        $this->token = $token;
        $this->addValue($node, $value);
    }

    public function mergeToken(CheckToken $token): bool
    {
        if ($this->token != $token->getToken()) {
            // Tokens of different types cannot be merged
            return false;
        }

        /** @var CheckValue $tokenValue */
        foreach ($token->getValues() as $tokenValue) {
            try {
                $this->mergeValue($tokenValue);
            } catch (\Exception $exception) {
                Log::debug("Merging token '{$this->token}'");
                throw $exception;
            }
        }

        return true;
    }

    /**
     * @return string
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * @return CheckValue[]
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function isTerminal(): bool
    {
        return $this->hasMultipleValues() || !$this->hasValueAny();
    }

    /**
     * @return bool
     */
    public function hasMultipleValues(): bool
    {
        return (count($this->values) > 1);
    }

    public function hasValueAny(): bool
    {
        return $this->values[0]->isNull();
    }

    public function setReferenceNode(DOMElement $refNode)
    {
        foreach ($this->values as &$value) {
            /** @var CheckValue $value */
            $value->setReferenceNode($refNode);
        }
    }

    private function addValue(DOMElement $node, string $value = null): CheckValue
    {
        if (!is_null($this->findValue($value))) {
            Log::critical("Already defined value '{$value}' in '{$this->token}'");
        }

        $checkValue = new CheckValue($node, $value);
        $this->insertValue($checkValue);

        return $checkValue;
    }

    private function findValue(?string $value = null): ?CheckValue
    {
        foreach ($this->values as $tokenValue) {
            if ($tokenValue->getValue() === $value) {
                return $tokenValue;
            }
        }

        return null;
    }

    private function insertValue(CheckValue $checkValue)
    {
        if ($checkValue->isNull()) {
            // A null value is always the first one
            array_unshift($this->values, $checkValue);
        } else {
            array_push($this->values, $checkValue);
        }
    }

    private function mergeValue(CheckValue $newValue)
    {
        $prevValue = $this->findValue($newValue->getValue());
        if (is_null($prevValue)) {
            // If this value does not exist, inserts the new value with all his descendant tokens
            $this->insertValue($newValue);
        } else {
            // If the value already exists, merge each descendant token with the current ones
            if (!$newValue->hasChildren()) {
                // debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
                throw new \Exception("Adding a value '{$newValue->getValue()}' without descendants into an already existing value");
            }
            if (!$prevValue->hasChildren()) {
                throw new \Exception("Adding a value '{$newValue->getValue()}' into an already existing value without descendants");
            }

            $prevValue->getChildren()->mergeTree($newValue->getChildren());
        }
    }

    private function dump() {

    }
}