<?php


namespace ItiCps\IGrammar\Syntax;

use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class SyntaxItem
{
    /** @var TokenTypeItem[] */
    private array $typeItems = [];

    private bool $hasEmpty = false;

    public function addToken(SyntaxToken $token, string $ownerId = ""): void
    {
        if (!isset($this->typeItems[$token->getType()])) {

            if ($ownerId && $ownerId[0] == "?") {
                // Virtual tokens do not generate new types
                return;
            }
            $this->typeItems[$token->getType()] = new TokenTypeItem($token->getType());
        }

        $this->typeItems[$token->getType()]->addToken($token, $ownerId);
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

    public function hasMultipleTypes(): bool
    {
        return count($this->typeItems) > 1;
    }

    public function hasType(string $type): bool
    {
        return array_key_exists($type, $this->typeItems);
    }

    public function findType(string $type): ?TokenTypeItem
    {
        if ($this->hasType($type)) {
            return $this->typeItems[$type];
        }

        return null;
    }

    public function hasMultipleValues(string $type): bool
    {
        return $this->hasType($type) && $this->typeItems[$type]->hasMultipleValues();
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
                foreach ($valueItem->getNodeIds() as $nodes_l) {
                    foreach ($nodes_l as $nodeId) {
                        $tokens[] = new SyntaxToken($typeItem->getType(), $valueItem->getValue(), $nodeId);
                    }
                }
            }
        }

        return $tokens;
    }

    /**
     * It checks if there are values with multiple ownerIds
     * Extra SyntaxItems stored at the NodeItem are ignored.
     *
     * @return bool
     */
    public function isUnresolved(): bool
    {
        foreach ($this->getTypeItems() as $typeItem) {
            if ($typeItem->hasMultipleNodeIds()) {
                return true;
            }
        }

        return false;
    }

    /**
     * It merges the first level of another SyntaxItem
     * Extra SyntaxItems stored at their NodeItems are ignored.
     *
     * @param SyntaxItem $item
     */
    public function mergeItem(SyntaxItem $item, string $ownerId = "")
    {
        foreach ($item->getTokens() as $token) {
            $this->addToken($token, $ownerId);
        }

        if ($item->hasEmpty()) $this->setEmpty(true);
    }

    public function __clone()
    {
        foreach ($this->typeItems as &$value) {
            $value = clone $value;
        }
    }

    public function dump(int $depth = 0, string $verbosityLevel = LogLevel::DEBUG)
    {
        $tab = str_repeat("   ", $depth);
        foreach ($this->getTypeItems() as $typeItem) {
            Log::log($verbosityLevel, "{$tab} > SYNTAX: {$typeItem->getType()}");
            foreach ($typeItem->getValueItems() as $valueItem) {
                Log::log($verbosityLevel, "{$tab}     Value: '" . $valueItem->getValue() . "'");
                $nodes_l = [];
                foreach ($valueItem->getNodeIds() as $ownerId => $id_l) {
                    $nodes_l[] = "$ownerId <" . implode(":", $id_l) . ">";
                }
                Log::log($verbosityLevel, "{$tab}     Nodes: " . implode(" | ", $nodes_l));

                if (!is_null($valueItem->getNext())) {
                    Log::log($verbosityLevel, "{$tab}     Resolution:");
                    Log::log($verbosityLevel, "{$tab}       >>>>>");
                    $valueItem->getNext()->dump($depth + 2);
                    Log::log($verbosityLevel, "{$tab}       <<<<<");
                }
            }
        }

        if ($this->hasEmpty()) {
            Log::log($verbosityLevel, "{$tab} > SYNTAX: <EMPTY>");
        }
    }

    public function toString(string $sep = " | "): string
    {
        $list = [];
        foreach ($this->getTypeItems() as $typeItem) {
            $list[] = $typeItem->toString($sep);
        }

        return implode($sep, $list);
    }
}