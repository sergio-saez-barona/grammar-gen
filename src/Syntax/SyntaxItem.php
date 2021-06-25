<?php


namespace IGrammar\Syntax;

use ItiCps\Support\Facades\Log;
use IGrammar\Input\Token;

class SyntaxItem
{
    /** @var TokenTypeItem[] */
    private $typeItems = [];

    private $hasEmpty = false;

    public function addToken(SyntaxToken $token)
    {
        if (!isset($this->typeItems[$token->getType()])) {
            $this->typeItems[$token->getType()] = new TokenTypeItem($token->getType());
        }

        switch ($token->getType()) {
            case Token::EMPTY:
                $this->hasEmpty = true;
                break;
            default:
                $this->typeItems[$token->getType()]->addToken($token);
                break;
        }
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
    public function getTokens() : array
    {
        $tokens = [];
        foreach ($this->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                foreach ($valueItem->getNodeItems() as $nodeItem) {
                    $tokens[] = new SyntaxToken($typeItem->getType(), $valueItem->getValue(), $nodeItem->getNodeId());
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
    public function mergeItem(SyntaxItem $item) {
        foreach($item->getTokens() as $token) {
            $this->addToken($token);
        }
    }
}