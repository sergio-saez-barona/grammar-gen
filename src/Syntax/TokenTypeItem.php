<?php


namespace ItiCps\IGrammar\Syntax;


use ItiCps\Support\Facades\Log;

class TokenTypeItem
{
    const TOKENID = "TOKENID";
    const KEYWORD = "KEYWORD";
    const SYMBOL = "SYMBOL";
    const EOF = "EOF";

    private string $type;

    /** @var TokenValueItem[] $valueItems */
    private array $valueItems;

    /**
     * TokenTypeItem constructor.
     * @param string $type
     */
    public function __construct(string $type)
    {
        $this->type = $type;
        $this->valueItems = [];
    }

    /**
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return TokenValueItem[]
     */
    public function getValueItems(): array
    {
        return $this->valueItems;
    }

    public function hasMultipleValues(): bool
    {
        return count($this->valueItems) > 1;
    }


    public function findValue(string $value): ?TokenValueItem
    {
        if (array_key_exists($value, $this->valueItems)) {
            return $this->valueItems[$value];
        }

        return null;
    }

    /**
     * It checks if there are values with multiple ownerIds
     * Extra SyntaxItems stored at the NodeItem are ignored.
     *
     * @return bool
     */
    public function hasMultipleNodeIds(): bool
    {
        foreach ($this->getValueItems() as $valueItem) {
            if ($valueItem->hasMultipleNodeIds()) {
                // This value has multiple nodes Ids
                return true;
            }
        }

        return false;
    }


    public function addToken(SyntaxToken $token, string $ownerId = "")
    {
        if ($this->type != $token->getType()) {
            Log::critical("Adding an invalid token type '{$token->getType()}' to a token item '{$this->type}'");
        }

        if (!isset($this->valueItems[$token->getValue()])) {
            if ($ownerId && $ownerId[0] == "?") {
                // Virtual tokens do not generate new values
                return;
            }

            $this->valueItems[$token->getValue()] = new TokenValueItem($token->getValue());
        }

        $this->valueItems[$token->getValue()]->addToken($token, $ownerId);
    }

    public function toString(string $sep = " | "): string
    {
        $list = [];
        foreach ($this->getValueItems() as $valueItem) {
            $value = $valueItem->getValue();
            if ($this->getType() == self::TOKENID) {
                $list[] = "<" . strtolower($value) . ">";
            } else {
                $list[] = "'{$value}'";
            }
        }

        return implode($sep, $list);
    }

    public function __clone()
    {
        foreach ($this->valueItems as &$value) {
            $value = clone $value;
        }
    }

}