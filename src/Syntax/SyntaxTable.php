<?php

namespace IGrammar\Syntax;

use IGrammar\DOM\DOMVisitor;
use IGrammar\EBNF\Type;
use DOMDocument;
use DOMElement;
use DOMXPath;
use IGrammar\Input\Token;
use ItiCps\Support\Facades\Log;

class SyntaxTable
{
    /** @var DOMDocument */
    private $dom;

    /** @var DOMVisitor */
    private $process;

    /** @var DOMXPath */
    private $xpath;

    /** @var SyntaxItem[] */
    private $rules = [];

    /** @var SyntaxItem[] */
    private $nodes = [];

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->xpath = new DOMXPath($dom);
    }

    public function computeFirst()
    {
        // Resolve all rules
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $name = $rule->getAttribute("name");
            if (isset($this->rules[$name])) {
                Log::debug("SKIP. Rule '$name' is already solved");
                // This rule is already solved
                continue;
            }

            Log::debug("BEGIN Rule '$name'");
            Log::incTab();

            // This rules is in-progress
            $this->rules[$name] = null;
            $this->process->visit($rule);

            Log::decTab();
            Log::debug("END Rule '$name'");
        } // endfor

        // Resolve the pending identifiers
        $identifiers = $this->dom->getElementsByTagName(Type::IDENTIFIER);
        foreach ($identifiers as $ident) {
            $nodeId = $ident->getAttribute("nodeId");
            $identSyntax = $this->nodes[$nodeId] ?? null;

            if (is_null($identSyntax)) {
                $name = $ident->getAttribute("value");
                $this->nodes[$nodeId] = $this->rules[$name];
            }

        } // endfor

    }

    public function findRuleSyntax(string $name)
    {
        return $this->rules[$name] ?? null;
    }

    /**
     * @param DOMElement $node
     * @return SyntaxItem|null
     */
    public function getNodeSyntax(DOMElement $node): ?SyntaxItem
    {
        $nodeId = $node->getAttribute("nodeId");

        if ($node->tagName == Type::IDENTIFIER && !isset($this->nodes[$nodeId])) {
            // The referred rule is not resolved yet, but it is needed

            $name = $node->getAttribute("value");
            // Log::debug("Resolving '$name'");

            if (array_key_exists($name, $this->rules) && is_null($this->rules[$name])) {
                // The required identifier refers a rule that is already marked as ongoing,
                //  so  some kind of recursion is present
                Log::critical($node->getAttribute("position") .
                    ": The grammar is left recursive on rule '$name'.\nLook into the DOM file to locate the problem!");
            }

            // To allow recursion detection
            $this->rules[$name] = null;

            $nodeList = $this->xpath->query("/syntax/rule[@id='$name']");
            if ($nodeList->count() == 0) {
                Log::critical($node->getAttribute("position") . ": Rule '$name' not found!");
            }

            /** @var DOMElement $rule */
            $rule = $nodeList->item(0);

            Log::debug("BEGIN Rule '$name'");
            Log::incTab();
            // Resolve the rule syntax first
            $this->process->visit($rule);
            Log::decTab();
            Log::debug("END Rule '$name'");

            $ruleSyntax = $this->rules[$name];

            $this->nodes[$nodeId] = $ruleSyntax;
        }

        return $this->nodes[$nodeId] ?? null;
    }

    /**
     * @return array
     */
    public function getRules(): array
    {
        return $this->rules;
    }

    public function visitRule(DOMElement $node)
    {
        $name = $node->getAttribute("name");

        // Visitor pattern ensures that child nodes are visited first
        $firstChildSyntax = $this->getNodeSyntax($node->firstChild);
        $this->rules[$name] = $firstChildSyntax;

        $this->setNode($node, $firstChildSyntax);
    }

    public function visitChoice(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");
        $choiceItem = new SyntaxItem();

        /** @var DOMElement $child */
        $emptyCount = 0;
        foreach ($node->childNodes as $child) {
            $childItem = $this->getNodeSyntax($child);
            if ($childItem->hasEmpty()) {
                $emptyCount++;
            }

            $choiceItem->mergeItem($childItem);
        }

        if ($emptyCount > 1) {
            Log::critical("More than one empty choice in choice '{$nodeId}'.\nThe grammar is ambiguous.\nLook into the DOM file to locate the problem!");
        } elseif ($emptyCount == 1) {
            $choiceItem->setEmpty(true);
        }

        $this->setNode($node, $choiceItem);
    }

    public function visitRepeat(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Sets the 'first' from its first child
        $repeatItem = $this->getNodeSyntax($node->firstChild);

        if ($repeatItem->hasEmpty()) {
            Log::critical("Repeat node '{$nodeId}' has an empty body.\nThe grammar is ambiguous.\nLook into the DOM file to locate the problem!");
        }

        if ($node->getAttribute("min") == 0) {
            // Adds an empty token since the minimum number of repetitions is zero
            $repeatItem->setEmpty(true);
        }

        $this->setNode($node, $repeatItem);
    }

    public function visitOption(DOMElement $node)
    {
        // Sets the 'first' from its first child
        $optionItem = $this->getNodeSyntax($node->firstChild);

        // Adds an empty token since the first child is optional
        $optionItem->setEmpty(true);

        $this->setNode($node, $optionItem);
    }

    public function visitGroup(DOMElement $node)
    {
        $groupItem = $this->getNodeSyntax($node->firstChild);

        $this->setNode($node, $groupItem);
    }

    public function visitSequence(DOMElement $node)
    {
        $sequenceItem = new SyntaxItem();

        foreach ($node->childNodes as $child) {
            $hasEmpty = false;

            $childItem = $this->getNodeSyntax($child);
            $sequenceItem->mergeItem($childItem);

            if ($childItem->hasEmpty()) {
                $hasEmpty = true;
            } else {
                break;
            }
        }

        $sequenceItem->setEmpty($hasEmpty);

        $this->setNode($node, $sequenceItem);
    }

    public function visitIdentifier(DOMElement $node)
    {
        // Get the name of the non-terminal
        $name = $node->getAttribute("value");

        // If the rule is not resolved yet, then it is pending=null
        $ruleSyntax = $this->rules[$name] ?? null;

        $this->setNode($node, $ruleSyntax);
    }

    public function visitTokenId(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $tokenIdItem = new SyntaxItem();

        // It assumes that the type is already defined in Token
        $type = $node->getAttribute("value");

        // Tokens have no fixed value
        $newToken = new SyntaxToken($type, "", $nodeId);

        $tokenIdItem->addToken($newToken);

        $this->setNode($node, $tokenIdItem);
    }

    public function visitTerminal(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $terminalItem = new SyntaxItem();

        // Find out if it is a symbol or a keyword
        $value = $node->getAttribute("value");
        if (trim($value, "A..Za..z0..9_") == "") {
            $type = Token::IDENT;
        } else {
            $type = Token::SYMBOL;
        }

        $terminalToken = new SyntaxToken($type, $value, $nodeId);

        $terminalItem->addToken($terminalToken);

        $this->setNode($node, $terminalItem);
    }

    public function setNode(DOMElement $node, ?SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->nodes[$nodeId] = $value;
    }
}