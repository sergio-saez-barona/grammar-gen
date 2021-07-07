<?php


namespace IGrammar\Syntax;

use IGrammar\Input\Token;

class SyntaxItem
{
    /** @var TokenTypeItem[] */
    private array $typeItems = [];

    private bool $hasEmpty = false;

    public function addToken(SyntaxToken $token)
    {
        if (!isset($this->typeItems[$token->getType()])) {
            $this->typeItems[$token->getType()] = new TokenTypeItem($token->getType());
        }

        $this->typeItems[$token->getType()]->addToken($token);
    }

    /**
     * @return bool
     */
    public function hasEmpty(): bool
    {
        return $this->hasEmpty;
    }

    /**
     * @param bool $hasEmpty
     */
    public function setEmpty(bool $hasEmpty): void
    {
        $this->hasEmpty = $hasEmpty;
    }

    /**
     * @return TokenTypeItem[]
     */
    public function getTypeItems(): array
    {
        return $this->typeItems;
    }

    /**
     * It returns the list of tokens at the first level.
     * Extra SyntaxItems stored at the NodeItem are ignored.
     *
     * @return SyntaxToken[]
     */
    public function getTokens(): array
    {
        $tokens = [];
        foreach ($this->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                foreach ($valueItem->getNodeIds() as $nodeId) {
                    $tokens[] = new SyntaxToken($typeItem->getType(), $valueItem->getValue(), $nodeId);
                }
            }
        }

        return $tokens;
    }

    /**
     * It merges the first level of another SyntaxItem
     * Extra SyntaxItems stored at their NodeItems are ignored.
     *
     * @param SyntaxItem $item
     */
    public function mergeItem(SyntaxItem $item)
    {
        foreach ($item->getTokens() as $token) {
            $this->addToken($token);
        }
    }

    public function __clone()
    {
        foreach ($this->typeItems as &$value) {
            $value = clone $value;
        }
    }

    public function dump()
    {
        foreach ($this->getTypeItems() as $typeItem) {
            $str = $typeItem->getType() . " [";
            $values_l = [];
            foreach ($typeItem->getValueItems() as $valueItem) {
                $value = "'" . $valueItem->getValue() . "' <";
                $nodes_l = [];
                foreach ($valueItem->getNodeIds() as $nodeId) {
                    $nodes_l[] = $nodeId;
                }
                $value .= implode(" | ", $nodes_l) . ">";
                $values_l[] = $value;
            }

            $str .= implode(", ", $values_l) ."]";

            echo "SYNTAX: $str\n";
        }
    }

}