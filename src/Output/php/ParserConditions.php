<?php


namespace ItiCps\IGrammar\Output\php;

use \DOMElement;

use ItiCps\Support\Facades\Log;
use ItiCps\IGrammar\Syntax\SyntaxItem;
use ItiCps\IGrammar\Syntax\TokenValueItem;
use ItiCps\IGrammar\Syntax\TokenTypeItem;

trait ParserConditions
{
    protected $onlyFirstLevel = false;

    protected function getSyntaxCondition(SyntaxItem $syntaxItem, int $index = 0): string
    {
        $or_l = [];

        foreach ($syntaxItem->getTypeItems() as $typeItem) {
            $cond_l = $this->getTypeItemCondition($typeItem, $index);
            $or_l = array_merge($or_l, $cond_l);
        }

        if (count($or_l) > 1) {
            $text = "(" . implode(") || \n    (", $or_l) . ")";
        } else {
            $text = $or_l[0];
        }

        return $text;
    }

    protected function getTypeItemCondition(TokenTypeItem $typeItem, int $index = 0): array
    {
        $cond_l = [];

        if ($typeItem->hasMultipleNodeIds()) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                $cond_l[] = $this->getValueItemCondition($typeItem, $valueItem, $index);
            }
        } else {
            $cond_l[] = $this->getSingleTypeTokenCondition($typeItem, $index);
        }

        return $cond_l;
    }

    protected function getValueItemCondition(TokenTypeItem $typeItem, TokenValueItem $valueItem, int $index = 0): string
    {
        $text =  $this->getSingleValueTokenCondition($typeItem, $valueItem, $index);
        $next = $valueItem->getNext();
        if (!is_null($next) && !$this->onlyFirstLevel) {
            $cond = $this->getSyntaxCondition($next, $index+1);
            $text .= " && \n    $cond";
        }

        return $text;
    }

    protected function getSingleTypeTokenCondition(TokenTypeItem $typeItem, int $index = 0): string
    {

        if ($typeItem->getType() == TokenTypeItem::TOKENID) {
            $params = $this->getListOfTokens([$typeItem]);
            $params .= ", null";
        } else {
            $params = $this->getSingleTokenTestParams($typeItem);
        }

        if ($index == 0) {
            $condition = "\$stream->test({$params})";
        } else {
            $condition = "\$stream->test({$params}, $index)";
        }

        return $condition;
    }

    protected function getSingleValueTokenCondition(TokenTypeItem $typeItem, TokenValueItem $valueItem, int $index = 0): string
    {

        if ($typeItem->getType() == TokenTypeItem::TOKENID) {
            $params = $this->convertValue(TokenTypeItem::TOKENID, $valueItem);
            $params .= ", null";
        } else {
            $params = $this->convertType($typeItem);
            $params .= ", " . $this->convertValue($typeItem->getType(), $valueItem);
        }

        if ($index == 0) {
            $condition = "\$stream->test({$params})";
        } else {
            $condition = "\$stream->test({$params}, $index)";
        }

        return $condition;
    }

    private function getSingleTokenTestParams(TokenTypeItem $typeItem)
    {
        $text = $this->convertType($typeItem);

        if ($typeItem->hasMultipleValues()) {
            $text .= ", " . $this->getListOfValues($typeItem->getType(), $typeItem->getValueItems());
        } else {
            $values_l = $typeItem->getValueItems();
            $value = reset($values_l);
            $text .= ", " . $this->convertValue($typeItem->getType(), $value);
        }

        return $text;
    }

    /**
     * @param string $type
     * @param TokenValueItem[] $values
     * @return string
     */
    private function getListOfValues(string $type, array $values): string
    {
        $list = [];
        foreach ($values as $value) {
            $list[] = $this->convertValue($type, $value);
        }

        if (count($list) > 1)
            return "[" . implode(", ", $list) . "]";
        else
            return $list[0];
    }

    /**
     * @param TokenTypeItem[] $typeItems
     * @return string
     */
    private function getListOfTokens(array $typeItems)
    {
        $list = [];
        foreach ($typeItems as $typeItem) {
            if ($typeItem->getType() == TokenTypeItem::TOKENID) {
                foreach ($typeItem->getValueItems() as $value) {
                    $list[] = $this->convertValue(TokenTypeItem::TOKENID, $value);
                }
            } else {
                $list[] = $this->convertType($typeItem);
            }
        }

        if (count($list) > 1)
            return "[" . implode(", ", $list) . "]";
        else
            return $list[0];
    }

    protected function isFirstTerminalRequired(DOMElement $node, $debug = false): bool
    {
        if (in_array($node->nodeName, ["identifier", "choice"])) {
            return true;
        } elseif (in_array($node->nodeName, ["terminal", "tokenid"])) {
            return false;
        } else {
            $value = $this->isFirstTerminalRequired($node->firstChild);
            return $value;
        }
    }

    protected function isChoiceDirectDescendant(DOMElement $node): bool
    {
        if ($node->nodeName == "group") {
            return $this->isChoiceDirectDescendant($node->firstChild);
        } elseif ($node->nodeName == "choice") {
            return true;
        } else {
            return false;
        }
    }

    protected function findFirstTerminalChild(DOMElement $node)
    {
        if (in_array($node->nodeName, ["identifier", "terminal", "tokenid"])) {
            return $node;
        } else {
            return $this->findFirstTerminalChild($node->firstChild);
        }
    }

}