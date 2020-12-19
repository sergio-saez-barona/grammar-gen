<?php


namespace IGrammar\Lang\php;

use \DOMElement;

use IGrammar\Grammar\CheckToken;
use IGrammar\Grammar\CheckTree;
use IGrammar\Grammar\CheckValue;
use ItiCps\Support\Facades\Log;

trait ParserConditions
{
    /**
     * @param CheckTree $checkList
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getCondition(CheckTree $checkList, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
    {
        return $this->getListCondition($checkList, 0, $expect, $consumeIfTerminal, $testMethod);
    }

    /**
     * @param CheckTree $checkList
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getListCondition(CheckTree $checkList, $index, $expect = false, $consumeIfTerminal = false, $testMethod = "check")
    {
        if ($checkList->hasMultipleChildren()) {
            $condition = $this->getMultipleTokenCondition($checkList, $index, $expect);
        } else {
            /** @var CheckToken $token */
            $token = $checkList->getTokens()[0];
            $condition = $this->getFullTokenCondition($token, $index, $expect, $consumeIfTerminal, $testMethod);
        }

        return $condition;
    }

    /**
     * @param CheckToken $token
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getFullTokenCondition(
        CheckToken $token, $index = 0, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
    {
        $condition = $this->getSingleTokenCondition($token, $index, $expect, $consumeIfTerminal, $testMethod);

        if (!$token->isTerminal() && !$token->hasMultipleValues()) {
            // Terminal tokens has only one value
            $list = $token->getValues()[0]->getChildren();
            if ($list->childrenSize() > 0) {
                $sep = (!$expect) ? " && " : ";\n";
                $condition .= $sep . $this->getListCondition($list, $index + 1, $expect, $consumeIfTerminal, $testMethod);
            }
        }

        return $condition;
    }

    /**
     * @param CheckToken $token
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getSingleTokenCondition(
        CheckToken $token, $index = 0, $expect = false, $consumeIfTerminal = false, $testMethod = "check"): string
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
     * @param CheckTree $checkList
     * @param int $index
     * @param bool $expect
     * @param bool $consumeIfTerminal
     * @param string $testMethod
     * @return string
     */
    protected function getMultipleTokenCondition(CheckTree $list, $index = 0, $expect = false): string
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

    private function getMultipleTokenTestParams(CheckTree $list)
    {
        return $this->getListOfTokens($list->getTokens());
    }

    private function getSingleTokenTestParams(CheckToken $token)
    {
        $text = $this->convertValue("TOKEN", $token->getToken());

        if ($token->hasMultipleValues()) {
            $text .= ", " . $this->getListOfValues($token->getToken(), $token->getValues());
        } else {
            /** @var CheckValue $value */
            $value = $token->getValues()[0];
            if (!$value->isNull()) {
                $text .= ", " . $this->convertValue($token->getToken(), $value->getValue());
            }
        }

        return $text;
    }

    private function getListOfValues(string $type, array $values)
    {
        $list = [];
        foreach ($values as $value) {
            /** @var CheckValue $value */
            if ($value->isNull()) continue;

            $list[] = $this->convertValue($type, $value->getValue());
        }

        if (count($list) > 1)
            return "[" . implode(", ", $list) . "]";
        else
            return $list[0];
    }

    private function getListOfTokens(array $tokens)
    {
        $list = [];
        foreach ($tokens as $token) {
            /** @var CheckToken $token */
            $list[] = $this->convertValue("TOKEN", $token->getToken());
        }

        if (count($list) > 1)
            return "[" . implode(", ", $list) . "]";
        else
            return $list[0];
    }

}