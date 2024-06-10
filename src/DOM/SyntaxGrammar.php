<?php

namespace ItiCps\IGrammar\DOM;

use ItiCps\IGrammar\Facades\Grammar;
use ItiCps\IGrammar\Input\Type;
use ItiCps\IGrammar\Model\Syntax;
use ItiCps\IGrammar\Model\Rule;
use ItiCps\IGrammar\Model\Sequence;
use ItiCps\IGrammar\Model\Choice;
use ItiCps\IGrammar\Model\Group;
use ItiCps\IGrammar\Model\Repeat;
use ItiCps\IGrammar\Model\Option;
use ItiCps\IGrammar\Model\SyntaxNode;
use ItiCps\IGrammar\Model\Terminal;
use ItiCps\IGrammar\Model\Token;
use ItiCps\IGrammar\Model\Identifier;
use ItiCps\IGrammar\Model\TokenDefinition;
use ItiCps\IGrammar\Model\SyntaxItem;
use ItiCps\Input\Parser\ParserNode;

class SyntaxGrammar
{
    private \DOMDocument $dom;

    public function __construct(\DOMDocument $dom, string $model)
    {
        $this->dom = $dom;
        Grammar::loadModel($model);
    }

    public function getSyntax(): Syntax
    {
        $syntax = Grammar::create(Type::SYNTAX);

        foreach ($this->dom->getElementsByTagName(Type::RULE) as $element) {
            $rule = $this->newRule($element);
            $syntax->addToRules($rule);
        }

        foreach ($this->dom->getElementsByTagName(Type::TOKENDEF) as $element) {
            $tokenDefinition = $this->newTokenDefinition($element);
            $syntax->addToTokenDefinitions($tokenDefinition);
        }

        return $syntax;
    }

    private function setParserNodeAttributes(ParserNode $node, \DOMElement $element): void
    {
        if ($element->hasAttribute("position")) {
            list ($filename, $line, $column) = explode(":", $element->getAttribute("position"));
            $node->setTokenFilename($filename);
            $node->setTokenLine($line);
            $node->setTokenColumn($column);
        }
    }

    private function setNodeAttributes(SyntaxNode $node, \DOMElement $element): void
    {
        $this->setParserNodeAttributes($node, $element);

        $node->setNodeId($element->getAttribute("nodeId"));
        if ($element->hasAttribute("name")) {
            $node->setName($element->getAttribute("name"));
        }
        if ($element->hasAttribute("multiple")) {
            $node->setMultiple(true);
        }
        if ($element->hasAttribute("check")) {
            $node->setCheck($element->getAttribute("check"));
        }
    }

    private function setItemAttributes(SyntaxItem $item, \DOMElement $element): void
    {
        $this->setNodeAttributes($item, $element);

        if ($element->hasAttribute("value")) {
            $item->setValue($element->getAttribute("value"));
        }
    }

    private function newSyntaxNode(\DOMElement $element): SyntaxNode
    {
        $node = match ($element->tagName) {
            Type::CHOICE => $this->newChoice($element),
            Type::GROUP => $this->newGroup($element),
            Type::IDENTIFIER => $this->newIdentifier($element),
            Type::OPTION => $this->newOption($element),
            Type::REPEAT => $this->newRepeat($element),
            Type::SEQUENCE => $this->newSequence($element),
            Type::TERMINAL => $this->newTerminal($element),
            Type::TOKENID => $this->newToken($element),
        };

        return $node;
    }

    private function newRule(\DOMElement $element): Rule
    {
        $rule = Grammar::create(Type::RULE);

        $this->setNodeAttributes($rule, $element);

        if ($element->hasAttribute("reference")) {
            $rule->setReference(true);
        }
        if ($element->hasAttribute("type")) {
            $rule->setType($element->getAttribute("type"));
        }

        $rule->setChild($this->newSyntaxNode($element->firstElementChild));

        return $rule;
    }

    private function newSequence(\DOMElement $element): Sequence
    {
        $sequence = Grammar::create(Type::SEQUENCE);

        return $sequence;
    }

    private function newChoice(\DOMElement $element): Choice
    {
        $choice = Grammar::create(Type::CHOICE);

        $this->setNodeAttributes($choice, $element);

        foreach ($element->childNodes as $child) {
            $choice->addToChildren($this->newSyntaxNode($child));
        }

        return $choice;
    }

    private function newGroup(\DOMElement $element): Group
    {
        $group = Grammar::create(Type::GROUP);

        $this->setNodeAttributes($group, $element);

        $group->setChild($this->newSyntaxNode($element->firstElementChild));

        return $group;
    }

    private function newRepeat(\DOMElement $element): Repeat
    {
        $repeat = Grammar::create(Type::REPEAT);

        $this->setNodeAttributes($repeat, $element);

        if ($element->hasAttribute("min")) {
            $repeat->setMin(intval($element->getAttribute("min")));
        }

        $repeat->setChild($this->newSyntaxNode($element->firstElementChild));

        return $repeat;
    }

    private function newOption(\DOMElement $element): Option
    {
        $option = Grammar::create(Type::OPTION);

        $this->setNodeAttributes($option, $element);

        $option->setChild($this->newSyntaxNode($element->firstElementChild));

        return $option;
    }

    private function newTerminal(\DOMElement $element): Terminal
    {
        $terminal = Grammar::create(Type::TERMINAL);

        $this->setItemAttributes($terminal, $element);

        return $terminal;
    }

    private function newToken(\DOMElement $element): Token
    {
        $token = Grammar::create(Type::TOKENID);

        $this->setItemAttributes($token, $element);

        return $token;
    }

    private function newIdentifier(\DOMElement $element): Identifier
    {
        $identifier = Grammar::create(Type::IDENTIFIER);

        $this->setItemAttributes($identifier, $element);

        return $identifier;
    }

    private function newTokenDefinition(\DOMElement $element): TokenDefinition
    {
        $tokenDefinition = Grammar::create(Type::TOKENDEF);

        $this->setParserNodeAttributes($tokenDefinition, $element);

        if ($element->hasAttribute("name")) {
            $tokenDefinition->setName($element->getAttribute("name"));
        }

        if ($element->hasAttribute("value")) {
            $tokenDefinition->setValue($element->getAttribute("value"));
        }

        if ($element->hasAttribute("modifier")) {
            $tokenDefinition->setModifier($element->getAttribute("modifier"));
        }

        return $tokenDefinition;
    }

}