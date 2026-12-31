<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\C\CSwitch;
use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Facades\CodeFactory;
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
use Ssaezba\GrammarGen\Grammar\BaseChoice;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TokenType;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\TypeItem;
use Ssaezba\GrammarGen\Grammar\BaseOption;
use Ssaezba\GrammarGen\Grammar\BaseRepeat;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\ValueItem;
use Ssaezba\GrammarGen\Input\Token;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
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
        $syntaxTree = $this->getGrammar()->getSyntaxTree();

        $this->depth = Config::get("code.options.max-k");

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

        $optionSyntax = [];
        $textBlocks = [];
        $emptyChild = null;
        foreach ($this->getChildren() as $childNode) {
            $childCode = CodeFactory::createTextBlock();
            /** @var PhpCodeInterface $childNode */
            $childNode->addElementCode($childCode, $nodeVar);

            $childSyntax = $syntaxTree->getItemSyntax($childNode->getNodeId());
            $optionSyntax[$childNode->getNodeId()] = $childSyntax;
            $textBlocks[$childNode->getNodeId()] = $childCode;

            // An alternative that can match nothing, and is not guarded by its own condition
            if (!is_null($conditionSyntax) && $childSyntax->hasEmpty() &&
                !($childNode instanceof BaseOption) && !($childNode instanceof BaseRepeat)) {
                if (is_null($emptyChild)) {
                    $emptyChild = $childNode;
                } else {
                    Log::warning("The choice '{$this->getNodeId()}' has several alternatives that can be empty: " .
                        "'{$emptyChild->getNodeId()}' is used when no token matches");
                }
            }
        }

        $this->insertChoiceCode($choice, $optionSyntax, $textBlocks);

        // When none of the tokens that start the choice is found, the alternative that can be empty applies
        if (!is_null($emptyChild) && !is_null($conditionSyntax)) {
            $emptyCode = CodeFactory::createTextBlock();
            $emptyChild->addElementCode($emptyCode, $nodeVar);
            $choice->at("else")->appendContents($emptyCode);
        }

        Log::decTab(LogLevel::DEBUG);
    }

    /**
     * @param TextBlock $code
     * @param array $optionSyntax
     * @param array $textBlocks
     * @param int $lookahead
     * @return void
     */
    private function insertChoiceCode(
        TextBlock $code, array $optionSyntax, array $textBlocks, int $lookahead = 0): void
    {
        Log::debug("insertChoiceCode");

        $this->depth--;

        if ($this->depth < 0) {
            Log::critical("Max recursion " . Config::get("code.options.max-k") . " exceeded!");
        }

        $syntaxTree = $this->getGrammar()->getSyntaxTree();

        $childrenSyntax = SyntaxItem::create();
        foreach ($optionSyntax as $ownerId => $itemSyntax) {
            Log::debug("[{$this->depth}] Owner: $ownerId");
            // $itemSyntax->print("   ");
            $childrenSyntax->mergeSyntaxItem($itemSyntax, $ownerId);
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
            $identType = $childrenSyntax->findInTypeItems(TokenType::toIdent(TokenType::Token));
            $identValue = $identType->findInValueItems(Token::getName(Token::IDENT));

            // Move Token::IDENT from childrenSyntax to identSyntax
            if ($identType->hasMultipleValues()) {
                $identType->deleteFromValueItems($identValue);

                // Create a new type item with the ident value
                $identType = TypeItem::createType(TokenType::Token);
                $identType->addToValueItems($identValue);
            } else {
                $childrenSyntax->deleteFromTypeItems($identType);
            }

            $identSyntax->addToTypeItems($identType);

            // Condition syntax to differentiate this special case
            $conditionSyntax = $identSyntax->getConditionSyntaxItem($syntaxTree, $childrenSyntax,
                $this->getGrammar()->getMaxK());

            $ifCond = PhpCondition::getSyntaxCondition($conditionSyntax);
            Log::debug("if ($ifCond)");

            $ifCode = $code->addIf($ifCond);
            if (!$identValue->hasMultipleOwners()) {
                $ownerId = $identValue->getFirstOwner()->getOwnerId();
                Log::debug("  CODE[$ownerId]");
                $ifCode->appendContents($textBlocks[$ownerId]);
            } else {
                // First level is already checked
                $optionSyntax = $identValue->getOptionSyntax();
                $this->insertChoiceCode($ifCode, $optionSyntax, $textBlocks, $lookahead + 1);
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

        $tokenStr = ($lookahead > 0) ? "look($lookahead)" : "current()";

        if (!$syntaxItem->hasMultipleTypes() && !$syntaxItem->getFirstType()->hasMultipleValues()) {
            Log::debug("One type, one value");
            $typeItem = $syntaxItem->getFirstType();
            $valueItem = $typeItem->getFirstValue();

            $ifCond = $this->getIfCond($typeItem, $valueItem, $lookahead);

            Log::debug("  if ($ifCond)");
            $ifCode = $code->addIf($ifCond);

            if (!$valueItem->hasMultipleOwners()) {
                Log::debug("  One owner");
                $ownerId = $valueItem->getFirstOwner()->getOwnerId();

                Log::debug("    CODE[$ownerId]");
                $ifCode->appendContents($textBlocks[$ownerId]);
            } else {
                $optionSyntax = $valueItem->getOptionSyntax();
                $this->insertChoiceCode($ifCode, $optionSyntax, $textBlocks, $lookahead + 1);
            }

            if ($expectedTokens) {
                $errorCode = $ifCode->at("else");
                $errorCode->addSentence("\$stream->unexpectedToken(\$stream->{$tokenStr}, \"$expectedTokens\")");
            }
        } else {
            if (!$syntaxItem->hasMultipleTypes()) {
                $typeItem = $syntaxItem->getFirstType();
                if ($typeItem->getType() != TokenType::Token) {
                    Log::debug("Only one type");

                    $ifCond = $this->getIfCond($typeItem, null, $lookahead);

                    Log::debug("if ($ifCond)");
                    $nestedCode = $code->addIf($ifCond);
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
                $switchCond = $this->getSwitchCond(null, $lookahead);

                Log::debug("Multiple types");
                Log::debug("switch ($switchCond)");

                $switch = $code->addSwitch($switchCond);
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

        if ($typeItem->hasMultipleValues()) {
            Log::debug("  Type: multiple values");

            $switchCond = $this->getSwitchCond($typeItem, $lookahead);

            Log::debug("  switch ($switchCond)");
            $switch = $code->addSwitch($switchCond);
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

                $ifCond = $this->getIfCond($typeItem, $valueItem, $lookahead);

                Log::debug("  if ($ifCond)");
                $ifCode = $code->addIf($ifCond);

                Log::debug("    CODE[$ownerId]");
                $ifCode->appendContents($textBlocks[$ownerId]);
            } else {
                Log::debug("  Type: One value, multiple owners");

                $ifCond = $this->getIfCond($typeItem, $valueItem, $lookahead);

                Log::debug("  if ($ifCond)");
                $ifCode = $code->addIf($ifCond);

                $optionSyntax = $valueItem->getOptionSyntax();
                // var_dump($nestedNodes);
                $this->insertChoiceCode($ifCode, $optionSyntax, $textBlocks, $lookahead + 1);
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

                $nestedNodes = $valueItem->getOptionSyntax();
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

        return PhpHelper::escapeDoubleQuoted("'" . implode("' | '", $token_l) . "'");
    }

    private function getIfCond(TypeItem $typeItem, ?ValueItem $valueItem, int $lookahead = 0): string
    {
        if ($typeItem->getType() != TokenType::Token) {
            $typeStr = PhpHelper::convertType($typeItem);
            if (!is_null($valueItem)) {
                $valueStr = ", " . PhpHelper::convertValue($typeItem, $valueItem);
                $lookStr = ($lookahead > 0) ? ", $lookahead" : "";
            } else {
                $valueStr = ($lookahead > 0) ? ", null" : "";
                $lookStr = ($lookahead > 0) ? ", $lookahead" : "";
            }
            $condStr = "\$stream->test({$typeStr}{$valueStr}{$lookStr})";
        } else {
            $typeStr = PhpHelper::convertValue($typeItem, $valueItem);
            $lookStr = ($lookahead > 0) ? ", null, $lookahead" : "";
            $condStr = "\$stream->test({$typeStr}{$lookStr})";
        }

        return $condStr;
    }

    private function getSwitchCond(?TypeItem $typeItem, int $lookahead = 0): string
    {
        $tokenStr = ($lookahead > 0) ? "look($lookahead)" : "current()";
        $fieldStr = (is_null($typeItem) || $typeItem->getType() == TokenType::Token)
            ? "type" : "value";
        $condStr = "\$stream->{$tokenStr}->{$fieldStr}";

        return $condStr;
    }

}
