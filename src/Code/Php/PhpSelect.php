<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxTree;
use ItiCps\IGrammar\Grammar\SyntaxTree\TypeItem;

class PhpSelect
{

    /**
     * @param TextBlock $code
     * @param SyntaxTree $syntaxTree
     * @param array $optionNodes
     * @param array $textBlocks
     * @param string $expectedTokens
     * @param int $lookahead
     * @return void
     */
    public static function insertChoiceCode(
        TextBlock $code, SyntaxTree $syntaxTree, array $optionNodes, array $textBlocks,
        string    $expectedTokens, int $lookahead = 0): void
    {
        $childrenSyntax = SyntaxItem::create();
        foreach ($optionNodes as $ownerId => $nodes) {
            foreach ($nodes as $nodeId) {
                $childSyntax = $syntaxTree->getItemSyntax($nodeId);
                $childrenSyntax->mergeSyntaxItem($childSyntax, $ownerId);
            }
        }

        self::generateChoiceCode($code, $syntaxTree, $childrenSyntax, $textBlocks, $expectedTokens, $lookahead);
    }

    public static function generateChoiceCode(
        TextBlock $code, SyntaxTree $syntaxTree, SyntaxItem $syntaxItem, array $textBlocks,
        string    $expectedTokens, int $lookahead): void
    {
        $tokenStr = ($lookahead > 0) ? "look($lookahead)" : "current()";
        $condStr = "\$stream->{$tokenStr}->type";

        if (!$syntaxItem->hasMultipleTypes()) {
            $typeItem = $syntaxItem->getFirstType();

            $testStr = PhpHelper::convertType($typeItem);
            $expression = "$condStr == $testStr";

            $nestedCode = $code->addIf($expression);
            self::generateTypeCode($nestedCode, $syntaxTree, $typeItem, $textBlocks, $expectedTokens, $lookahead);

            if ($expectedTokens) {
                $errorCode = $nestedCode->at("else");
                $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
            }
        } else {
            $switch = $code->addSwitch($condStr);
            foreach ($syntaxItem->getTypeItems() as $typeItem) {
                $testStr = PhpHelper::convertType($typeItem);
                $nestedCode = $switch->addCase($testStr);
                self::generateTypeCode($nestedCode, $syntaxTree, $typeItem, $textBlocks, $expectedTokens, $lookahead);
            }
            if ($expectedTokens) {
                $errorCode = $switch->at("default");
                $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
            }
        }
    }

    public static function generateTypeCode(
        TextBlock $code, SyntaxTree $syntaxTree, TypeItem $typeItem, array $textBlocks,
        string    $expectedTokens, int $lookahead): void
    {
        $optionCache = [];

        $tokenStr = ($lookahead > 0) ? "look($lookahead)" : "current()";
        $switch = $code->addSwitch("\$stream->{$tokenStr}->value");
        foreach ($typeItem->getValueItems() as $valueItem) {
            $testStr = PhpHelper::convertValue($typeItem, $valueItem);
            if (!$valueItem->hasMultipleOwners()) {
                $ownerId = $valueItem->getFirstOwner()->getOwnerId();

                if (!isset($optionCache[$ownerId])) {
                    $nestedCode = $switch->addCase($testStr);
                    $nestedCode->appendContents($textBlocks[$ownerId]);
                    $optionCache[$ownerId] = $nestedCode;
                } else {
                    $optionCache[$ownerId]->addLabel($testStr);
                }
            } else {
                $nestedCode = $switch->addCase($testStr);

                $optionNodes = [];
                foreach ($valueItem->getNodeOwners() as $owner) {
                    $optionNodes[$owner->getOwnerId()] = [];
                    foreach ($owner->getNodes() as $nodeItem) {
                        $optionNodes[$owner->getOwnerId()][] = $nodeItem->getNodeId();
                    }
                }

                self::insertChoiceCode($nestedCode, $syntaxTree, $optionNodes, $textBlocks,
                    $expectedTokens, $lookahead + 1);
            }

        }
        if ($expectedTokens) {
            $errorCode = $switch->at("default");
            $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
        }

    }

}