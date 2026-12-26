<?php

/**
 * @file SyntaxItemOperations.php
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 *
 * @brief
 *     SyntaxItem EClass user operations implementation
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

use Ssaezba\GrammarGen\Input\Token;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;

trait SyntaxItemOperations
{
    /* Derived methods */

    /**
     * Returns reference #firstType
     * @return TypeItem
     */
    public function getFirstType(): TypeItem
    {
        return array_values($this->getTypeItems())[0];
    }

    /**
     * Returns attribute #multipleTypes
     * @return bool
     */
    public function hasMultipleTypes(): bool
    {
        return count($this->getTypeItems()) > 1;
    }

    /* Operations */

    public function hasTypeItem(int $type): bool
    {
        $typeItem = $this->findInTypeItems(TokenType::toIdent($type));

        return !is_null($typeItem);
    }

    public function hasValueItem(int $type, string $value): bool
    {
        $valueItem = $this->findInTypeItems(TokenType::toIdent($type))?->findInValueItems($value);

        return !is_null($valueItem);
    }

    public function hasTypeToken(int $token): bool
    {
        return $this->hasValueItem(TokenType::Token, Token::getName($token));
    }

    /**
     * Operation addToken
     */
    function addToken(int $type, string $value, string $nodeId): void
    {
        $typeItem = $this->findInTypeItems(TokenType::toIdent($type));
        if (is_null($typeItem)) {
            $typeItem = TypeItem::createType($type);
            $this->addToTypeItems($typeItem);
        }
        $typeItem->addValue($value, $nodeId);
    }

    /**
     * Operation mergeSyntaxItem
     */
    public function mergeSyntaxItem(SyntaxItem $item, string $ownerId): void
    {
        foreach ($item->getTypeItems() as $newTypeItem) {
            $typeItem = $this->findInTypeItems(TokenType::toIdent($newTypeItem->getType()));
            if (is_null($typeItem)) {
                $typeItem = TypeItem::createType($newTypeItem->getType());
                $this->addToTypeItems($typeItem);
            }
            $typeItem->mergeTypeItem($newTypeItem, $ownerId);
        }

        if ($item->hasEmpty()) {
            $this->setEmpty(true);
        }
    }

    /**
     * Operation resolveIdentifiers
     */
    public function resolveIdentifiers(SyntaxTree $syntax, string $ownerId): void
    {
        // Obtain list of identifiers
        $identifierType = $this->findInTypeItems(TokenType::toIdent(TokenType::Identifier));
        if (is_null($identifierType)) return;

        // Remove identifiers from the syntax item
        $this->deleteFromTypeItems($identifierType);

        foreach ($identifierType->getValueItems() as $identifierValue) {
            $identifier = $identifierValue->getValue();
            $syntaxRule = $syntax->findInRules($identifier);
            if ($syntaxRule->isPending()) {
                Log::warning("Grammar is left-recursive. Offending rule: '$identifier'");
                continue;
            }

            // Update the syntax with the syntax of the referred rule
            $this->mergeSyntaxItem($syntaxRule->getSyntax(), $ownerId);
        }
    }

    public function getConditionSyntaxItem(SyntaxTree $syntaxTree, SyntaxItem $nextSyntax, int $depth): ?SyntaxItem
    {
        if ($depth < 0) {
            $maxK = Config::get("code.options.max-k");
            Log::critical("Grammar requires more than {$maxK} levels of lookahead to be solved");
            return null;
        }

        $conditionItem = SyntaxItem::create();

        foreach ($this->getTypeItems() as $typeItem) {
            $conditionType = TypeItem::createType($typeItem->getType());
            $conditionItem->addToTypeItems($conditionType);

            foreach ($typeItem->getValueItems() as $valueItem) {
                $conditionValue = ValueItem::createValue($valueItem->getValue());
                $conditionType->addToValueItems($conditionValue);

                // Original nodes
                foreach ($valueItem->getNodeItems() as $nodeItem) {
                    $conditionValue->addNode($nodeItem->getNodeId());
                }

                // Conflicting nodes
                $conflictingNodes = $nextSyntax->getConflictingNodes($typeItem->getType(), $valueItem->getValue());
                if ($conflictingNodes) {
                    foreach ($conflictingNodes as $node) {
                        $conditionValue->addToConflictingNodes($node);
                    }
                }

                // $conditionItem->print("1>>");
                // Log::info("");

                $conditionValue->resolveConflictingNodes($syntaxTree, $depth);

                // $conditionItem->print("2>>");
                // Log::info("");
            }
        }

        return $conditionItem;
    }

    /**
     * Operation getConflictingNodes
     * @return NodeItem[]
     */
    public function getConflictingNodes(int $type, string $value): array
    {
        // $typeName = TokenType::convertTokenTypeToString[$type];
        // Log::info("  Checking: type: {$typeName} value: '{$value}'");
        // $this->print("  #>>");

        $nodeItems = [];

        switch ($type) {
            case TokenType::Keyword:
                // Identifier tokens can be confused with keywords!
                $nodeItems = (array)$this->findInTypeItems(TokenType::toIdent(TokenType::Token))
                    ?->findInValueItems(Token::getName(Token::IDENT))?->getNodeItems();
            // Check also if the keyword also has conflicts
            case TokenType::Symbol:
            case TokenType::Token:
                $conflictingNodes = (array)$this->findInTypeItems(TokenType::toIdent($type))
                    ?->findInValueItems($value)?->getNodeItems();
                $nodeItems = array_merge($nodeItems, $conflictingNodes);

                if ($type == TokenType::Token && $value == Token::getName(Token::IDENT)) {
                    $typeItem = $this->findInTypeItems(TokenType::toIdent(TokenType::Keyword));
                    if (!is_null($typeItem)) {
                        // All nodes can conflict
                        foreach ($typeItem->getValueItems() as $valueItem) {
                            $conflictingNodes = $valueItem->getNodeItems();
                            $nodeItems = array_merge($nodeItems, $conflictingNodes);
                        }
                    }
                }
                break;
            case TokenType::EOF:
                break;
            default:
                Log::critical("Unsupported type: " . TokenType::convertTokenTypeToString[$type]);
        }

        // Log::info("  ==> ". implode(", ", array_keys($nodeItems)));

        // return $nodeItems

        $outNodes = [];
        foreach ($nodeItems as $node) {
            /** @var NodeItem $copy */
            $copy = clone $node;
            $copy->unsetSyntax();
            $outNodes[] = $copy;
        }

        return $outNodes;
    }

    /**
     * Operation print
     */
    public function print(string $tab = ""): void
    {
        if ($this->hasEmpty()) {
            Log::info("{$tab}  +---- EMPTY");
        }

        $i_type = 0;
        $n_types = count($this->getTypeItems());
        foreach ($this->getTypeItems() as $typeItem) {
            $i_type++;
            if ($i_type < $n_types) {
                $sep_type = "|  ";
            } else {
                $sep_type = "   ";
            }
            Log::info("{$tab}  +--+- Type: " . TokenType::convertTokenTypeToString[$typeItem->getType()]);

            $i_value = 0;
            $n_values = count($typeItem->getValueItems());
            foreach ($typeItem->getValueItems() as $valueItem) {
                $i_value++;
                if ($i_value < $n_values) {
                    $sep_value = "|  ";
                } else {
                    $sep_value = "   ";
                }
                Log::info("{$tab}  {$sep_type}+--+- Value: '{$valueItem->getValue()}'");

                $i_node = 0;
                $n_nodes = count($valueItem->getNodeItems());
                foreach ($valueItem->getNodeItems() as $nodeItem) {
                    $i_node++;
                    if ($i_node < $n_nodes) {
                        $sep_node = "|--";
                    } else {
                        $sep_node = "+--";
                    }
                    Log::info("{$tab}  {$sep_type}{$sep_value}{$sep_node}-- Node: '{$nodeItem->getNodeId()}'");
                }

                $i_owner = 0;
                $n_owners = count($valueItem->getNodeOwners());
                foreach ($valueItem->getNodeOwners() as $nodeOwner) {
                    $i_owner++;
                    if ($i_owner < $n_owners) {
                        $sep_owner = "|--";
                    } else {
                        $sep_owner = "+--";
                    }
                    Log::info("{$tab}  {$sep_type}{$sep_value}{$sep_owner}-- Owner: '{$nodeOwner->getOwnerId()}'");

                    $i_node = 0;
                    $n_nodes = count($nodeOwner->getNodes());
                    foreach ($nodeOwner->getNodes() as $nodeItem) {
                        $i_node++;
                        if ($i_node < $n_nodes) {
                            $sep_node = "|--";
                        } else {
                            $sep_node = "+--";
                        }
                        Log::info("{$tab}  {$sep_type}{$sep_value}{$sep_owner[0]}  {$sep_node}-- Node: '{$nodeItem->getNodeId()}'");
                    }

                }

                foreach ($valueItem->getConflictingNodes() as $nodeItem) {
                    $i_node++;
                    if ($i_node < $n_nodes) {
                        $sep_node = "|--";
                    } else {
                        $sep_node = "+--";
                    }
                    Log::info("{$tab}  {$sep_type}{$sep_value}{$sep_node}-- Conflict: '{$nodeItem->getNodeId()}'");

                    $nodeItem->getSyntax()?->print("{$tab}  {$sep_type}{$sep_value}  |  ");
                }
            }
        }
    }

    
    public function hasIdentifiers(): bool
    {
        // // TODO
        $_identifiers = null;

        return $_identifiers;
    }
}

