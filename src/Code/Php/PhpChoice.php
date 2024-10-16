<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\C\CSwitch;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\IGrammar\Grammar\BaseChoice;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\TokenType;
use ItiCps\IGrammar\Grammar\SyntaxTree\TypeItem;
use ItiCps\IGrammar\Input\Token;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class PhpChoice extends BaseChoice implements PhpCodeInterface
{
    private int $depth = 0;

    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $this->depth = 0;
        Log::debug("CODE: Choice {$this->getNodeId()}");
        Log::incTab(LogLevel::DEBUG);

        // If choice can be empty, the condition has to be checked
        $conditionSyntax = $this->getConditionSyntaxItem();
        if (!is_null($conditionSyntax)) {
            $cond = PhpCondition::getSyntaxCondition($conditionSyntax);
            $choice = $code->addIf($cond);
        } else {
            $choice = $code;
        }

        $optionNodes = [];
        $textBlocks = [];
        foreach ($this->getChildren() as $childNode) {
            $code = CodeFactory::createTextBlock();
            /** @var PhpCodeInterface $childNode */
            $childNode->addElementCode($code, $nodeVar);

            $optionNodes[$childNode->getNodeId()] = [$childNode->getNodeId()];
            $textBlocks[$childNode->getNodeId()] = $code;
        }

        $this->insertChoiceCode($choice, $optionNodes, $textBlocks);

        Log::decTab(LogLevel::DEBUG);
    }

    /**
     * @param TextBlock $code
     * @param array $optionNodes
     * @param array $textBlocks
     * @param int $lookahead
     * @return void
     */
    private function insertChoiceCode(
        TextBlock $code, array $optionNodes, array $textBlocks, int $lookahead = 0): void
    {
        Log::debug("insertChoiceCode");

        $this->depth++;

        if ($this->depth > 15) {
            Log::critical("Max recursion exceeded!");
        }

        $syntaxTree = $this->getGrammar()->getSyntaxTree();

        $childrenSyntax = SyntaxItem::create();
        foreach ($optionNodes as $ownerId => $nodes) {
            foreach ($nodes as $nodeId) {
                if ($nodeId instanceof SyntaxItem) {
                    $childSyntax = $nodeId;
                } else {
                    $childSyntax = $syntaxTree->getItemSyntax($nodeId);
                }
                $childrenSyntax->mergeSyntaxItem($childSyntax, $ownerId);
            }
        }

        if ($lookahead == 0 && !is_null($this->getConditionSyntaxItem())) {
            $expectedTokens = "";
        } else {
            $expectedTokens = $this->getExpectedTokens($childrenSyntax);
        }

        // Check special case
        // There are IDENT and KEYWORDs at the same time
        if ($childrenSyntax->hasTypeToken(Token::IDENT) &&
            $childrenSyntax->hasTypeItem(TokenType::Keyword)) {

            // Solve first the IDENTs to be sure that they are not confused with KEYWORDs
            // since both use similar code to be parsed
            $identSyntax = SyntaxItem::create();
            $identType = $childrenSyntax->findInTypeItems(TokenType::Token);
            $identValue = $identType->findInValueItems(Token::getName(Token::IDENT));

            // Move Token::IDENT from childrenSyntax to identSyntax
            if ($identType->hasMultipleValues()) {
                $identType->removeFromValueItems($identValue);

                // Create a new type item with the ident value
                $identType = TypeItem::createType(TokenType::Token);
                $identType->addToValueItems($identValue);
            } else {
                $childrenSyntax->removeFromTypeItems($identType);
            }

            $identSyntax->addToTypeItems($identType);

            // Condition syntax to differentiate this special case
            $conditionSyntax = $identSyntax->getConditionSyntaxItem($syntaxTree, $childrenSyntax,
                $this->getGrammar()->getMaxK());

            $condition = PhpCondition::getSyntaxCondition($conditionSyntax);
            Log::debug("if ($condition)");
            $ifCode = $code->addIf($condition);
            if (!$identValue->hasMultipleOwners()) {
                $ownerId = $identValue->getFirstOwner()->getOwnerId();
                Log::debug("  CODE[$ownerId]");
                $ifCode->appendContents($textBlocks[$ownerId]);
            } else {
                // First level is already checked
                $identNodes = $identValue->getOptionNodes();
                $this->insertChoiceCode($ifCode, $identNodes, $textBlocks, $lookahead + 1);
            }

            // The other choices are located at the else code
            $code = $ifCode->at("else");
        }

        $this->generateChoiceCode($code, $childrenSyntax, $textBlocks, $expectedTokens, $lookahead);
    }

    private function generateChoiceCode(
        TextBlock $code, SyntaxItem $syntaxItem, array $textBlocks,
        string    $expectedTokens, int $lookahead): void
    {
        Log::debug("generateChoiceCode");
        $syntaxItem->print(str_repeat("  ", $this->depth));

        if (!$syntaxItem->hasMultipleTypes() && !$syntaxItem->getFirstType()->hasMultipleValues()) {
            $typeItem = $syntaxItem->getFirstType();
            $valueItem = $typeItem->getFirstValue();
            $lookStr = ($lookahead > 0) ? ", $lookahead" : "";

            if ($typeItem->getType() != TokenType::Token) {
                $typeStr = PhpHelper::convertType($typeItem);
                $valueStr = PhpHelper::convertValue($typeItem, $valueItem);
                $lookStr = ($lookahead > 0) ? ", $lookahead" : "";
                $condStr = "\$stream->test({$typeStr}, {$valueStr}{$lookStr})";
            } else {
                $typeStr = PhpHelper::convertValue($typeItem, $valueItem);
                $lookStr = ($lookahead > 0) ? ", null, $lookahead" : "";
                $condStr = "\$stream->test({$typeStr}{$lookStr})";
            }

            Log::debug("  if ($condStr)");
            $ifCode = $code->addIf($condStr);

            Log::debug("    NeXT");
            $nestedNodes = $valueItem->getNextNodes();
            // var_dump($nestedNodes);
            $this->insertChoiceCode($ifCode, $nestedNodes, $textBlocks, $lookahead + 1);

            if ($expectedTokens) {
                $errorCode = $ifCode->at("else");
                $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
            }
        } else {
            $tokenStr = ($lookahead > 0) ? "look($lookahead)" : "current()";
            $condStr = "\$stream->{$tokenStr}->type";

            if (!$syntaxItem->hasMultipleTypes()) {
                $typeItem = $syntaxItem->getFirstType();
                if ($typeItem->getType() != TokenType::Token) {
                    Log::debug("Only one type");
                    $testStr = PhpHelper::convertType($typeItem);
                    $expression = "$condStr == $testStr";

                    Log::debug("if ($expression)");
                    $nestedCode = $code->addIf($expression);
                    $this->generateTypeCode($nestedCode, $typeItem, $textBlocks, $expectedTokens, $lookahead);

                    if ($expectedTokens) {
                        $errorCode = $nestedCode->at("else");
                        $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
                    }
                } else {
                    Log::debug("Type is token");
                    $this->generateTypeCode($code, $typeItem, $textBlocks, $expectedTokens, $lookahead);
                }
            } else {
                Log::debug("Multiple types");
                Log::debug("switch ($condStr)");
                $switch = $code->addSwitch($condStr);
                foreach ($syntaxItem->getTypeItems() as $typeItem) {
                    if ($typeItem->getType() != TokenType::Token) {
                        $testStr = PhpHelper::convertType($typeItem);
                        Log::debug("case ($testStr)");
                        $nestedCode = $switch->addCase($testStr);
                        $this->generateTypeCode($nestedCode, $typeItem, $textBlocks, $expectedTokens, $lookahead);
                    } else {
                        $this->generateTypeCases($switch, $typeItem, $textBlocks, $lookahead);
                    }
                }

                if ($expectedTokens) {
                    $errorCode = $switch->at("default");
                    $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
                }
            }
        }
    }

    private function generateTypeCode(
        TextBlock $code, TypeItem $typeItem, array $textBlocks,
        string    $expectedTokens, int $lookahead): void
    {
        Log::debug("generateTypeCode");

        $tokenStr = ($lookahead > 0) ? "look($lookahead)" : "current()";
        $fieldStr = ($typeItem->getType() == TokenType::Token) ? "type" : "value";
        $valueStr = "\$stream->{$tokenStr}->{$fieldStr}";

        if ($typeItem->hasMultipleValues()) {
            Log::debug("  Type: multiple values");
            Log::debug("  switch ($valueStr)");
            $switch = $code->addSwitch($valueStr);
            $this->generateTypeCases($switch, $typeItem, $textBlocks, $lookahead);

            if ($expectedTokens) {
                $errorCode = $switch->at("default");
                $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
            }
        } else {
            $valueItem = $typeItem->getFirstValue();

            if (!$valueItem->hasMultipleOwners()) {
                Log::debug("  Type: One value, one owner");
                $ownerId = $valueItem->getFirstOwner()->getOwnerId();

                $testStr = PhpHelper::convertValue($typeItem, $valueItem);
                $expression = "$valueStr == $testStr";

                Log::debug("  if ($expression)");
                $ifCode = $code->addIf($expression);

                Log::debug("    CODE[$ownerId]");
                $ifCode->appendContents($textBlocks[$ownerId]);
            } else {
                Log::debug("  Type: One value, multiple owners");
                $testStr = PhpHelper::convertValue($typeItem, $valueItem);
                $expression = "$valueStr == $testStr";

                Log::debug("  if ($expression)");
                $ifCode = $code->addIf($expression);

                Log::debug("    NeXT");
                $nestedNodes = $valueItem->getNextNodes();
                // var_dump($nestedNodes);
                die();
                $this->insertChoiceCode($ifCode, $nestedNodes, $textBlocks, $lookahead + 1);
            }

            if ($expectedTokens) {
                $errorCode = $ifCode->at("else");
                $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
            }
        }
    }

    private function generateTypeCases(CSwitch $switch, TypeItem $typeItem, array $textBlocks, int $lookahead): void
    {
        Log::debug("generateTypeCases");

        $optionCache = [];
        foreach ($typeItem->getValueItems() as $valueItem) {
            $testStr = PhpHelper::convertValue($typeItem, $valueItem);
            if (!$valueItem->hasMultipleOwners()) {
                Log::debug("    Value: Only one owner");
                Log::debug("    case ($testStr)");
                $ownerId = $valueItem->getFirstOwner()->getOwnerId();

                Log::debug("      CODE[$ownerId]");
                if (!isset($optionCache[$ownerId])) {
                    $nestedCode = $switch->addCase($testStr);
                    $nestedCode->appendContents($textBlocks[$ownerId]);
                    $optionCache[$ownerId] = $nestedCode;
                } else {
                    $optionCache[$ownerId]->addLabel($testStr);
                }
            } else {
                Log::debug("    Value: Multiple owners");
                Log::debug("    case ($testStr)");
                // var_dump($valueItem);
                $nestedCode = $switch->addCase($testStr);

                $nestedNodes = $valueItem->getOptionNodes();
                $this->insertChoiceCode($nestedCode, $nestedNodes, $textBlocks, $lookahead + 1);
            }

        }
    }

    private function getExpectedTokens(SyntaxItem $syntaxItem): string
    {
        $token_l = [];

        foreach ($syntaxItem->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                $token_l[] = $valueItem->getValue();
            }
        }

        return "'" . implode("' | '", $token_l) . "'";
    }


}
