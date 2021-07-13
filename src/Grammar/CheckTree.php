<?php


namespace IGrammar\Grammar;

use ItiCps\Support\Facades\Log;
use DOMElement;

class SyntaxItem
{
    private $optional = false;
    private $terminal = false;
    private $incomplete = false;

    private $tokens = [];

    public function addToken(DOMElement $node, string $token, ?string $value = null): ?CheckToken
    {
        $token = new CheckToken($node, $token, $value);

        return $this->mergeToken($token);
    }

    public function mergeToken(CheckToken $token)
    {
        /** @var CheckToken $child */
        $prevToken = $this->findToken($token->getToken());
        if (is_null($prevToken)) {
            $this->insertToken($token);
            return $token;
        } else {
            $prevToken->mergeToken($token);
            return $prevToken;
        }
    }

    private function findToken(string $tokenId)
    {
        foreach ($this->tokens as $token) {
            if ($token->getToken() === $tokenId)
                return $token;
        }
        return null;
    }

    private function insertToken(CheckToken $token)
    {
        $this->tokens[] = $token;
    }

    public function mergeTree(SyntaxItem $tree)
    {
        foreach ($tree->getTokens() as $newToken) {
            $this->mergeToken($newToken);
        }
    }

    /**
     * @return array
     */
    public function getTokens(): array
    {
        return $this->tokens;
    }

    public function appendTree(SyntaxItem $tree): bool
    {
        if ($tree->childrenSize() != 1) {
            return false;
        }

        $newtoken = $tree->getTokens()[0];

        return $this->appendToken($newtoken);
    }

    public function childrenSize(): int
    {
        return count($this->tokens);
    }

    public function appendToken(CheckToken $token): bool
    {
        switch ($this->childrenSize()) {
            case 0:
                $this->insertToken($token);
                return true;
            case 1:
                /** @var CheckToken $currentToken */
                $currentToken = $this->getTokens()[0];
                if ($currentToken->hasMultipleValues()) {
                    return false;
                }

                /** @var CheckValue $currentValue */
                $currentValue = $currentToken->getValues()[0];
                return $currentValue->getChildren()->appendToken($token);
            default:
        }

        return false;
    }

    public function hasMultipleChildren(): bool
    {
        return count($this->tokens) > 1;
    }

    /**
     * @return bool
     */
    public function isOptional(): bool
    {
        return $this->optional;
    }

    /**
     * @param bool $optional
     * @return SyntaxItem
     */
    public function setOptional(bool $optional): SyntaxItem
    {
        $this->optional = $optional;
        return $this;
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
     * @return SyntaxItem
     */
    public function setTerminal(bool $terminal): SyntaxItem
    {
        $this->terminal = $terminal;
        return $this;
    }

    /**
     * @return bool
     */
    public function isIncomplete(): bool
    {
        return $this->incomplete;
    }

    /**
     * @param bool $incomplete
     */
    public function setIncomplete(bool $incomplete): void
    {
        $this->incomplete = $incomplete;
    }

    public function setReferenceNode(DOMElement $refNode) {
        foreach ($this->tokens as &$token) {
            /** @var CheckToken $token */
            $token->setReferenceNode($refNode);
        }
    }

}