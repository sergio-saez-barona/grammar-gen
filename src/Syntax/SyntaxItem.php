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

    public function dump(int $depth = 0)
    {
        $tab = str_repeat("   ", $depth);
        foreach ($this->getTypeItems() as $typeItem) {
            echo "{$tab} > SYNTAX: {$typeItem->getType()}\n";
            foreach ($typeItem->getValueItems() as $valueItem) {
                echo "{$tab}     Value: '" . $valueItem->getValue() . "'\n";
                $nodes_l = [];
                foreach ($valueItem->getNodeIds() as $nodeId) {
                    $nodes_l[] = $nodeId;
                }
                echo "{$tab}     Nodes: ". implode(" | ", $nodes_l) . "\n";

                if (count($valueItem->getNodeIds()) > 1) {
                    echo "{$tab}     Resolution:\n";
                    echo "{$tab}       >>>>>\n";
                    $valueItem->getNext()->dump($depth  + 2);
                    echo "{$tab}       <<<<<\n";
                }
            }
        }
    }

}