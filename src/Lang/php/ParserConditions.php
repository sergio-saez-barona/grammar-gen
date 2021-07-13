<?php


namespace IGrammar\Lang\php;

use \DOMElement;

use ItiCps\Support\Facades\Log;
use IGrammar\Syntax\SyntaxItem;
use IGrammar\Syntax\TokenValueItem;
use IGrammar\Syntax\TokenTypeItem;

trait ParserConditions
{
    /**
     * @param SyntaxItem $syntaxItem
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getCondition(SyntaxItem $syntaxItem, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
    {
        return $this->getListCondition($syntaxItem, 0, $expect, $consumeIfTerminal, $testMethod);
    }

    /**
     * @param SyntaxItem $syntaxItem
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getListCondition(SyntaxItem $syntaxItem, $index, $expect = false, $consumeIfTerminal = false, $testMethod = "check")
    {
        if ($syntaxItem->hasMultipleTypes()) {
            $condition = $this->getMultipleTokenCondition($syntaxItem, $index, $expect);
        } else {
            /** @var TokenTypeItem $token */
            $token = $syntaxItem->getTypeItems()[0];
            $condition = $this->getFullTokenCondition($token, $index, $expect, $consumeIfTerminal, $testMethod);
        }

        return $condition;
    }

    /**
     * @param TokenTypeItem $token
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getFullTokenCondition(
        TokenTypeItem $token, $index = 0, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
    {
        $condition = $this->getSingleTokenCondition($token, $index, $expect, $consumeIfTerminal, $testMethod);

        if (!$token->hasMultipleValues()) {
            // Terminal tokens has only one value
            $next = $token->getValueItems()[0]->getNext();
            if (!is_null($next)) {
                $sep = (!$expect) ? " && " : ";\n";
                $condition .= $sep . $this->getListCondition($next, $index + 1, $expect, $consumeIfTerminal, $testMethod);
            }
        }

        return $condition;
    }

    /**
     * @param TokenTypeItem $token
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getSingleTokenCondition(
        TokenTypeItem $token, $index = 0, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
    {
        $test = ($expect) ? "expect" : "test";

        if ($token->hasValueAny() && is_null($this->topChoice())) {
            $params = $this->getListOfTokens([$token]);
        } else {
            $params = $this->getSingleTokenTestParams($token);
        }

        if ($index == 0) {
            if ($consumeIfTerminal && $token->isTerminal()) {
                $condition = "\$stream->{$testMethod}({$params})";
            } else {
                $condition = "\$stream->{$test}({$params})";
            }
        } else {
            if (!$expect) {
                $condition = "\$stream->{$test}({$params}, $index)";
            } else {
                $condition = "\$stream->{$test}({$params})";
            }
        }

        return $condition;
    }

    /**
     * @param SyntaxItem $checkList
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getMultipleTokenCondition(SyntaxItem $list, $index = 0, $expect = false): string
    {
        $test = ($expect) ? "expect" : "test";

        $params = $this->getMultipleTokenTestParams($list);
        if ($index == 0) {
            $condition = "\$stream->{$test}({$params})";
        } else {
            if (!$expect) {
                $condition = "\$stream->{$test}({$params}, $index)";
            } else {
                $condition = "\$stream->{$test}({$params})";
            }
        }

        return $condition;
    }

    private function getMultipleTokenTestParams(SyntaxItem $item)
    {
        return $this->getListOfTokens($item->get);
    }

    private function getSingleTokenTestParams(TokenTypeItem $token)
    {
        $text = $this->convertType($token);

        if ($token->hasMultipleValues()) {
            $text .= ", " . $this->getListOfValues($token->getType(), $token->getValueItems());
        } else {
            $value = $token->getValueItems()[0];
            $text .= ", " . $this->convertValue($token->getType(), $value);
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
     * @param TokenTypeItem[] $tokens
     * @return string
     */
    private function getListOfTokens(array $tokens)
    {
        $list = [];
        foreach ($tokens as $token) {
            if ($token->getType() == TokenTypeItem::TOKENID && $token->hasMultipleValues()) {
                foreach ($token->getValueItems() as $value) {
                    $list[] = $this->convertValue(TokenTypeItem::TOKENID, $value);
                }
            } else {
                $list[] = $this->convertType($token);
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