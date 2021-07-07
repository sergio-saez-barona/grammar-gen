<?php

namespace IGrammar\Syntax;

use IGrammar\DOM\DOMVisitor;
use IGrammar\EBNF\Type;
use DOMDocument;
use DOMElement;
use DOMXPath;
use IGrammar\Input\Token;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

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
    private $syntax = [];

    /** @var SyntaxItem[] */
    private $firstItems = [];

    /** @var SyntaxItem[] */
    private $nextItems = [];

    /** @var string[][] */
    private array $nextAlias = [];

    private int $maxK = 1;

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->xpath = new DOMXPath($dom);
        $this->maxK = Config::get("code.options.max-k", 1);
    }

    public function computeSyntax()
    {
        $this->resolveInitialSyntax();
        $this->setFirstItems();
        $this->resolveNextSyntax();

        $this->resolveLookaheadItems();

        $this->printSyntax();
    }

    /**
     * @param string $name
     * @return SyntaxItem|null
     */
    public function findRuleSyntax(string $name): ?SyntaxItem
    {
        return $this->rules[$name] ?? null;
    }

    /**
     * @return array
     */
    public function getRules(): array
    {
        return $this->rules;
    }

    public function initialSyntaxRule(DOMElement $node)
    {
        $name = $node->getAttribute("name");

        // Visitor pattern ensures that child nodes are visited first
        $firstChildSyntax = $this->getNodeSyntax($node->firstChild);
        $this->rules[$name] = $firstChildSyntax;

        $this->setNodeSyntax($node, $firstChildSyntax);
    }

    public function nextSyntaxRule(DOMElement $node)
    {
        $name = $node->getAttribute("name");

        // Next items: Find where this rule is invoked from
        $nodeList = $this->xpath->query("//identifier[@value='$name']");

        $this->initNextInfo($node);
        foreach ($nodeList as $identifier) {
            $this->addNextAlias($node, $identifier->getAttribute("nodeId"));
        }
    }

    public function initialSyntaxChoice(DOMElement $node)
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
            Log::critical("More than one empty option in choice '{$nodeId}'.\nThe grammar is ambiguous.\nLook into the DOM file to locate the problem!");
        } elseif ($emptyCount == 1) {
            $choiceItem->setEmpty(true);
        }

        $this->setNodeSyntax($node, $choiceItem);
    }

    public function nextSyntaxChoice(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias are the same for all their children
        foreach ($node->childNodes as $child) {
            $this->addNextAlias($child, $nodeId);
        }
    }

    public function initialSyntaxRepeat(DOMElement $node)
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

        $this->setNodeSyntax($node, $repeatItem);
    }

    public function nextSyntaxRepeat(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);

        // As its child is in a loop, the child's first syntax item is also part of the next set
        $repeatItem = $this->getNodeSyntax($node->firstChild);

        $this->addNextItem($node->firstChild, $repeatItem);
    }

    public function initialSyntaxOption(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Sets the 'first' from its first child
        $optionItem = $this->getNodeSyntax($node->firstChild);

        // Adds an empty token since the first child is optional
        $optionItem->setEmpty(true);

        $this->setNodeSyntax($node, $optionItem);
    }

    public function nextSyntaxOption(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);
    }

    public function initialSyntaxGroup(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $groupItem = $this->getNodeSyntax($node->firstChild);

        $this->setNodeSyntax($node, $groupItem);
    }

    public function nextSyntaxGroup(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Next item alias for its child
        $this->addNextAlias($node->firstChild, $nodeId);
    }

    public function initialSyntaxSequence(DOMElement $node)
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

        $this->setNodeSyntax($node, $sequenceItem);
    }

    public function nextSyntaxSequence(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        // Set alias for the sequence members
        $lastEmpty = true; // Last element always inherits the parent alias
        for ($child = $node->lastChild; !is_null($child) && $lastEmpty; $child = $child->previousSibling) {
            $childFirstSyntax = $this->getFirstSyntax($child);
            if ($lastEmpty) {
                $this->addNextAlias($child, $nodeId);
            }
            $lastEmpty = $childFirstSyntax->hasEmpty();
        }

        // Merge first syntax of the next element as the next syntax.
        for ($child = $node->firstChild; !is_null($child); $child = $child->nextSibling) {
            // We merge the first syntax of next items until one of them has not empty item
            $lastEmpty = true; // initial condition to apply the merge to the this child
            for ($nextChild = $node->nextSibling; !is_null($nextChild) && $lastEmpty; $nextChild = $nextChild->nextSibling) {
                $nextSyntax = $this->getFirstSyntax($nextChild);
                $lastEmpty = $nextSyntax->hasEmpty();
                $this->addNextItem($child, $nextSyntax);
            }
        }
    }

    /**
     * @param DOMElement $node
     */
    public function beforeNextSyntax(DOMElement $node)
    {
        // Initializes next info in top-down manner due to depth-first visiting pattern
        $this->initNextInfo($node);
    }

    public function initialSyntaxIdentifier(DOMElement $node)
    {
        // Get the name of the non-terminal
        $name = $node->getAttribute("value");

        // If the rule is not resolved yet, then it is pending=null
        $ruleSyntax = $this->rules[$name] ?? null;

        $this->setNodeSyntax($node, $ruleSyntax);
    }

    public function initialSyntaxTokenId(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $tokenIdItem = new SyntaxItem();

        // It assumes that the type is already defined in Token
        $type = $node->getAttribute("value");

        // Tokens have no fixed value
        $newToken = new SyntaxToken($type, "", $nodeId);

        $tokenIdItem->addToken($newToken);

        $this->setNodeSyntax($node, $tokenIdItem);
    }

    public function initialSyntaxTerminal(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        $terminalItem = new SyntaxItem();

        // Find out if it is a symbol or a keyword
        $value = $node->getAttribute("value");
        if (trim($value, "A..Za..z0..9_") == "") {
            $type = "IDENT";
        } else {
            $type = "SYMBOL";
        }

        $terminalToken = new SyntaxToken($type, $value, $nodeId);

        $terminalItem->addToken($terminalToken);

        $this->setNodeSyntax($node, $terminalItem);
    }


    public function printSyntax(): void
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->printSyntaxNode($rule);
        }
    }

    public function printSyntaxNode(DOMElement $node, int $depth = 0): void
    {
        $nodeId = $node->getAttribute("nodeId");
        echo str_repeat("   ", $depth) . "NODE: {$nodeId} " .
            (($node->hasAttribute("name")) ? "-> " . $node->getAttribute("name") : "") . "\n";
        $this->syntax[$nodeId]->dump($depth);

        if (!$node->hasChildNodes())
            return;

        foreach ($node->childNodes as $childNode) {
            $this->printSyntaxNode($childNode, $depth + 1);
        }
    }

    private function setNodeSyntax(DOMElement $node, ?SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->syntax[$nodeId] = $value;
    }

    /**
     * @param DOMElement $node
     * @return SyntaxItem
     */
    private function getNodeSyntax(DOMElement $node): SyntaxItem
    {
        $nodeId = $node->getAttribute("nodeId");

        if ($node->tagName == Type::IDENTIFIER && !isset($this->syntax[$nodeId])) {
            // The referred rule is not resolved yet, but it is needed

            $name = $node->getAttribute("value");
            // Log::debug("Resolving '$name'");

            if (array_key_exists($name, $this->rules) && is_null($this->rules[$name])) {
                // The required identifier references a rule that is already marked as ongoing,
                //  so some kind of recursion exists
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
            Log::incTab(LogLevel::DEBUG);
            // Resolve the rule syntax first
            $this->process->visit($rule, "initialSyntax");
            Log::decTab(LogLevel::DEBUG);
            Log::debug("END Rule '$name'");

            $this->syntax[$nodeId] = $this->rules[$name];
        }

        if (!isset($this->syntax[$nodeId])) {
            debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
            Log::critical($node->getAttribute("position") . ": Node '$nodeId' cannot be resolved!");
        }

        return $this->syntax[$nodeId];
    }

    /**
     * Resolve the initial syntax items for each grammar node.
     * It considers it is a LL(1) grammar.
     * Otherwise, the required additional syntax info is computed in a another step.
     */
    private function resolveInitialSyntax(): void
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
            Log::incTab(LogLevel::DEBUG);

            // This rule is in-progress
            $this->rules[$name] = null;
            $this->process->visit($rule, "initialSyntax");

            Log::decTab(LogLevel::DEBUG);
            Log::debug("END Rule '$name'");
        }

        // Resolve the pending identifiers
        $this->resolvePendingIdentifiers();
    }

    /**
     * Identifiers that have not been required when resolving the rules are solved now.
     */
    private function resolvePendingIdentifiers(): void
    {
        $identifiers = $this->dom->getElementsByTagName(Type::IDENTIFIER);
        foreach ($identifiers as $ident) {
            $nodeId = $ident->getAttribute("nodeId");
            $identSyntax = $this->syntax[$nodeId] ?? null;

            if (is_null($identSyntax)) {
                $name = $ident->getAttribute("value");
                if (!isset($this->rules[$name])) {
                    Log::critical($ident->getAttribute("position") . ": Rule '$name' not found!");
                }
                $this->syntax[$nodeId] = $this->rules[$name];
            }

        } // endfor
    }

    /**
     * After computing initial syntax items, these are established as the firstItems.
     * Clone is used as the syntax items are going to be modified if a LL(k) is required.
     */
    private function setFirstItems()
    {
        foreach ($this->syntax as $nodeId => $item) {
            $this->firstItems[$nodeId] = clone $item;
        }
    }

    /**
     * Resolve the next syntax items for each grammar node.
     */
    private function resolveNextSyntax(): void
    {
        // Resolve all rules
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule, "nextSyntax");
        }

        // Add end symbol to the root rule
        $endToken = new SyntaxToken("EOF", "", "");
        $endSyntax = new SyntaxItem();
        $endSyntax->addToken($endToken);
        $this->addNextItem($this->dom->firstChild->firstChild, $endSyntax);

        // Resolve the pending aliases
        $this->resolveNextAliases();
    }

    private function resolveNextAliases()
    {
        do {
            $progress = false;
            $pending = false;
            foreach ($this->nextAlias as $nodeId => $list) {
                if (!empty($list)) {
                    foreach ($list as $alias) {
                        // If the alias is already solved
                        if (empty($this->nextAlias[$alias])) {
                            // The next item of my alias is my next item
                            $this->nextItems[$nodeId]->mergeItem($this->nextItems[$alias]);
                            // Remove the alias, as it is already resolved
                            unset($this->nextAlias[$nodeId][$alias]);
                            $progress = true;
                        }
                    }

                    if (!empty($this->nextAlias[$nodeId])) {
                        $pending = true;
                    }
                }
            }

            if (!$progress && $pending) {
                Log::critical("Next items resolutions is blocked");
            }

        } while ($pending);
    }

    private function resolveLookaheadItems()
    {
        foreach ($this->syntax as $nodeId => &$nodeSyntax) {
            $this->resolveLookaheadNode($nodeId, $nodeSyntax);
        }
    }

    private function resolveLookaheadNode(string $nodeId, SyntaxItem $nodeSyntax, int $laLevel = 1)
    {
        foreach ($nodeSyntax->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                if (count($valueItem->getNodeIds()) > 1) {
                    // This node cannot be resolved with current k lookahead level
                    if ($laLevel >= $this->maxK) {
                        Log::critical("Required lookahead for node '$nodeId' is higher than maximum K allowed ({$this->maxK})");
                    }

                    // Go a step forward
                    $nextStepSyntax = new SyntaxItem();

                    foreach ($valueItem->getNodeIds() as $id) {
                        $branchSyntax = $this->nextItems[$id];
                        $nextStepSyntax->mergeItem($branchSyntax);
                    }

                    // Check if the lookahead requirement is already solved
                    $this->resolveLookaheadNode($nodeId, $nextStepSyntax, $laLevel + 1);

                    $valueItem->setNext($nextStepSyntax);
                }
            }
        }
    }

    private function initNextInfo(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->nextAlias[$nodeId] = [];
        $this->nextItems[$nodeId] = new SyntaxItem();
    }

    private function addNextAlias(DOMElement $node, string $alias)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->nextAlias[$nodeId][$alias] = $alias;
    }

    private function addNextItem(DOMElement $node, SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->nextItems[$nodeId]->mergeItem($value);
    }

    /**
     * @param DOMElement $node
     * @return SyntaxItem
     */
    private function getFirstSyntax(DOMElement $node): SyntaxItem
    {
        $nodeId = $node->getAttribute("nodeId");

        if (!isset($this->firstItems[$nodeId])) {
            Log::critical($node->getAttribute("position") . ": Node '$nodeId' first syntax is not resolved!");
        }

        return $this->firstItems[$nodeId];
    }

}