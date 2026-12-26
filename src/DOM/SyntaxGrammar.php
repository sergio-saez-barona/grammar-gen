<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\DOM;

use Ssaezba\GrammarGen\Facades\Syntax;
use Ssaezba\GrammarGen\Input\Type;
use Ssaezba\GrammarGen\Model\Choice;
use Ssaezba\GrammarGen\Model\Grammar;
use Ssaezba\GrammarGen\Model\Group;
use Ssaezba\GrammarGen\Model\Identifier;
use Ssaezba\GrammarGen\Model\Option;
use Ssaezba\GrammarGen\Model\Repeat;
use Ssaezba\GrammarGen\Model\Rule;
use Ssaezba\GrammarGen\Model\Sequence;
use Ssaezba\GrammarGen\Model\SyntaxItem;
use Ssaezba\GrammarGen\Model\SyntaxNode;
use Ssaezba\GrammarGen\Model\Terminal;
use Ssaezba\GrammarGen\Model\Token;
use Ssaezba\GrammarGen\Model\TokenDefinition;
use Ssaezba\ParserSupport\ParserNode;

class SyntaxGrammar
{
    private \DOMDocument $dom;
    private Grammar $grammar;

    public function __construct(\DOMDocument $dom, array $model)
    {
        $this->dom = $dom;
        Syntax::setModel($model);
    }

    public function getGrammar(): Grammar
    {
        $this->grammar = Syntax::create(Type::GRAMMAR);
        Syntax::setGrammar($this->grammar);

        foreach ($this->dom->getElementsByTagName(Type::RULE) as $element) {
            $rule = $this->newRule($element);
            $this->grammar->addToRules($rule);
        }

        foreach ($this->dom->getElementsByTagName(Type::TOKENDEF) as $element) {
            $tokenDefinition = $this->newTokenDefinition($element);
            $this->grammar->addToTokenDefinitions($tokenDefinition);
        }

        return $this->grammar;
    }

    private function setElementAttributes(ParserNode $node, \DOMElement $element): void
    {
        if ($element->hasAttribute("position")) {
            list ($filename, $line, $column) = explode(":", $element->getAttribute("position"));
            $node->setTokenFilename($filename);
            $node->setTokenLine($line);
            $node->setTokenColumn($column);
        }
        $node->setNodeId($element->getAttribute("nodeId"));
        if ($element->hasAttribute("name")) {
            $node->setName($element->getAttribute("name"));
        }
    }

    private function setNodeAttributes(SyntaxNode $node, \DOMElement $element): void
    {
        $this->setElementAttributes($node, $element);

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
        $rule = Syntax::create(Type::RULE);

        $this->setElementAttributes($rule, $element);

        if ($element->hasAttribute("varname")) {
            $rule->setVarname($element->getAttribute("varname"));
            if ($element->hasAttribute("volatile")) {
                $rule->setVolatile(true);
            }
        }
        if ($element->hasAttribute("reference")) {
            $rule->setReference(true);
        }
        if ($element->hasAttribute("implicit")) {
            $rule->setImplicit(true);
        }
        if ($element->hasAttribute("type")) {
            $rule->setType($element->getAttribute("type"));
        }
        if ($element->hasAttribute("alias")) {
            $rule->setAlias($element->getAttribute("alias"));
        }
        if ($element->hasAttribute("default")) {
            $rule->setDefault($element->getAttribute("default"));
        }

        $rule->setChild($this->newSyntaxNode($element->firstElementChild));

        return $rule;
    }

    private function newSequence(\DOMElement $element): Sequence
    {
        $sequence = Syntax::create(Type::SEQUENCE);

        $this->setNodeAttributes($sequence, $element);

        foreach ($element->childNodes as $child) {
            $sequence->addToChildren($this->newSyntaxNode($child));
        }

        return $sequence;
    }

    private function newChoice(\DOMElement $element): Choice
    {
        $choice = Syntax::create(Type::CHOICE);

        $this->setNodeAttributes($choice, $element);

        foreach ($element->childNodes as $child) {
            $choice->addToChildren($this->newSyntaxNode($child));
        }

        return $choice;
    }

    private function newGroup(\DOMElement $element): Group
    {
        $group = Syntax::create(Type::GROUP);

        $this->setNodeAttributes($group, $element);

        $group->setChild($this->newSyntaxNode($element->firstElementChild));

        return $group;
    }

    private function newRepeat(\DOMElement $element): Repeat
    {
        $repeat = Syntax::create(Type::REPEAT);

        $this->setNodeAttributes($repeat, $element);

        if ($element->hasAttribute("min")) {
            $repeat->setMin(intval($element->getAttribute("min")));
        }

        $repeat->setChild($this->newSyntaxNode($element->firstElementChild));

        return $repeat;
    }

    private function newOption(\DOMElement $element): Option
    {
        $option = Syntax::create(Type::OPTION);

        $this->setNodeAttributes($option, $element);

        $option->setChild($this->newSyntaxNode($element->firstElementChild));

        return $option;
    }

    private function newTerminal(\DOMElement $element): Terminal
    {
        $text = $element->getAttribute("value");
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $text)) {
            $terminal = Syntax::create(Type::KEYWORD);
            $this->setItemAttributes($terminal, $element);

            $this->grammar->addToKeywords($terminal);
        } else {
            $terminal = Syntax::create(Type::SYMBOL);
            $this->setItemAttributes($terminal, $element);

            $this->grammar->addToSymbols($terminal);
        }

        return $terminal;
    }

    private function newToken(\DOMElement $element): Token
    {
        $token = Syntax::create(Type::TOKENID);

        $this->setItemAttributes($token, $element);

        return $token;
    }

    private function newIdentifier(\DOMElement $element): Identifier
    {
        $identifier = Syntax::create(Type::IDENTIFIER);

        $this->setItemAttributes($identifier, $element);

        return $identifier;
    }

    private function newTokenDefinition(\DOMElement $element): TokenDefinition
    {
        $tokenDefinition = Syntax::create(Type::TOKENDEF);

        $this->setElementAttributes($tokenDefinition, $element);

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