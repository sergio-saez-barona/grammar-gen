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
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor
    }

    public function findRuleSyntax(string $name)
    {
        return $this->rules[$name] ?? null;
    }

    public function getNodeSyntax(DOMElement $node): ?SyntaxItem
    {
        return $this->nodes[$node->getAttribute("nodeId")] ?? null;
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
        if (isset($this->rules[$name]) && !is_null($this->rules[$name])) {
            // This rule is already solved
            return;
        }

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
        $name = $node->getAttribute("value");

        if (isset($this->rules[$name])) {
            if (is_null($this->rules[$name])) {
                Log::critical("The grammar is left recursive on rule '$name'.\nLook into the DOM file to locate the problem!");
            }
        } else {
            // To allow recursion detection
            $this->rules[$name] = null;

            /** @var DOMElement $rule */
            $rule = $this->xpath->query("/syntax/rule[@id='$name']")->item(0);

            // Resolve rule's first set
            $this->process->visit($rule);
        }

        $this->setNode($node, $this->rules[$name]);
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

    public function setNode(DOMElement $node, SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->nodes[$nodeId] = $value;
    }
}