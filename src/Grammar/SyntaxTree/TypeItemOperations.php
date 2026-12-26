<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

use Ssaezba\AppSupport\Support\Facades\Log;

trait TypeItemOperations
{
    /* Derived methods */

    /**
     * Returns reference #firstValue
     * @return ValueItem
     */
    public function getFirstValue(): ValueItem
    {
        return array_values($this->getValueItems())[0];
    }

    /**
     * Returns attribute #multipleValues
     * @return bool
     */
    public function hasMultipleValues(): bool
    {
        return count($this->getValueItems()) > 1;
    }

    /* Operations */

    /**
     * Operation createType
     * @param int $type
     * @return TypeItem
     */
    public static function createType(int $type): TypeItem
    {
        $typeItem = TypeItem::create();

        $typeItem->setType($type);

        return $typeItem;
    }

    /**
     * Operation addValue
     */
    public function addValue(string $value, string $nodeId): void
    {
        $valueItem = $this->findInValueItems($value);
        if (is_null($valueItem)) {
            $valueItem = ValueItem::createValue($value);
            $this->addToValueItems($valueItem);
        }
        $valueItem->addNode($nodeId);
    }

    /**
     * Operation mergeTypeItem
     */
    public function mergeTypeItem(TypeItem $item, string $ownerId): void
    {
        foreach ($item->getValueItems() as $newValueItem) {
            $valueItem = $this->findInValueItems($newValueItem->getValue());
            if (is_null($valueItem)) {
                $valueItem = ValueItem::createValue($newValueItem->getValue());
                $this->addToValueItems($valueItem);
            }
            $valueItem->mergeValueItem($newValueItem, $ownerId);
        }
    }

}

