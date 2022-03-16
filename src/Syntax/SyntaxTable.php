<?php

namespace IGrammar\Syntax;

use IGrammar\DOM\DOMVisitor;
use IGrammar\Input\Type;
use DOMDocument;
use DOMElement;
use DOMXPath;
use IGrammar\Input\Token;
use IGrammar\Lang\ebnf\ParserGrammar;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class SyntaxTable
{
    use SyntaxDebug;
    use InitialSyntaxTrait;
    use NextSyntaxTrait;

    /** @var DOMDocument */
    protected $dom;

    /** @var DOMVisitor */
    protected $process;

    /** @var DOMXPath */
    protected $xpath;

    /** @var SyntaxItem[] */
    protected $rules = [];

    /** @var SyntaxItem[] */
    protected $syntax = [];

    /** @var SyntaxItem[] */
    protected $firstItems = [];

    /** @var SyntaxItem[] */
    protected $nextItems = [];

    /** @var ParserGrammar */
    protected $grammar;

    /** @var string[][] */
    protected array $nextAlias = [];

    protected int $maxK = 1;

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->xpath = new DOMXPath($dom);
        $this->maxK = Config::get("code.options.max-k");

        $this->grammar = new ParserGrammar($dom);
    }

    public function computeSyntax()
    {
        $this->resolveInitialSyntax();
        $this->setFirstItems();
        $this->initNextItems();
        $this->resolveNextSyntax();

        $this->markConditionalAndRepeatItems();

        $this->resolveLookaheadItems();
        // $this->printNodeSyntax();
    }

    /**
     * @param string $name
     * @return SyntaxItem|null
     */
    public function findRuleSyntax(string $name): ?SyntaxItem
    {
        return $this->rules[$name] ?? null;
    }

    public function findNodeSyntax(DOMElement $node)
    {
        $nodeId = $node->getAttribute("nodeId");

        if (!isset($this->syntax[$nodeId])) {
            Log::critical($node->getAttribute("position") . ": Node '$nodeId' is not resolved!");
        }

        return $this->syntax[$nodeId];
    }

    protected function initNextItems()
    {
        foreach ($this->syntax as $nodeId => $syntax) {
            $this->nextAlias[$nodeId] = [];
            $this->nextItems[$nodeId] = new SyntaxItem();
        }
    }

    protected function setNodeSyntax(DOMElement $node, ?SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        $this->syntax[$nodeId] = $value;
    }

    protected function mergeNodeSyntax(DOMElement $node, ?SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        if (!isset($this->syntax[$nodeId])) {
            $this->syntax[$nodeId] = new SyntaxItem();
        }
        $this->syntax[$nodeId]->mergeItem($value, $nodeId);
    }

    /**
     * @param DOMElement $node
     * @return SyntaxItem
     */
    protected function getNodeSyntax(DOMElement $node): SyntaxItem
    {
        $nodeId = $node->getAttribute("nodeId");

        if ($node->tagName == Type::IDENTIFIER && !isset($this->syntax[$nodeId])) {
            // The referred rule is not resolved yet, but it is needed

            $name = $node->getAttribute("value");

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

            Log::debug("BEGIN Rule '$name' ($nodeId)");
            Log::incTab(LogLevel::DEBUG);
            // Resolve the rule syntax first
            $this->process->visit($rule, "initialSyntax");
            Log::decTab(LogLevel::DEBUG);
            Log::debug("END Rule '$name' ($nodeId)");

            $this->setNodeSyntax($node, $this->rules[$name]);

            Log::debug("IDENTIFIER {$nodeId} -> RULE {$rule->getAttribute('nodeId')}");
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
    protected function resolveInitialSyntax(): void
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
    protected function resolvePendingIdentifiers(): void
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
    protected function setFirstItems()
    {
        foreach ($this->syntax as $nodeId => $item) {
            $this->firstItems[$nodeId] = clone $item;
        }
    }

    /**
     * Resolve the next syntax items for each grammar node.
     */
    protected function resolveNextSyntax(): void
    {
        // Resolve all rules
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule, "nextSyntax");
        }

        // Add the end symbol to the root rule
        $endToken = new SyntaxToken(TokenTypeItem::EOF, "<eof>", "");
        $endSyntax = new SyntaxItem();
        $endSyntax->addToken($endToken);
        $this->addNextItem($this->dom->firstChild->firstChild, $endSyntax);

        // Resolve the pending aliases
        $this->resolveNextAliases();
    }

    protected function resolveNextAliases()
    {
        do {
            $progress = false;
            $pending = false;
            foreach ($this->nextAlias as $nodeId => $list) {
                if (!empty($list)) {
                    foreach ($list as $alias) {
                        Log::debug( "ALIAS: {$nodeId} resolving '{$alias}'");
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

    protected function markConditionalAndRepeatItems()
    {
        $options_l = $this->dom->getElementsByTagName(Type::OPTION);
        $repeats_l = $this->dom->getElementsByTagName(Type::REPEAT);
        foreach ([$options_l, $repeats_l] as $list) {
            foreach ($list as $node) {
                $nodeId = $node->getAttribute("nodeId");

                // Merges option syntax with its next element
                // Question mark avoids the creation of unnecessary items
                $this->syntax[$nodeId]->mergeItem($this->nextItems[$nodeId], "?next-{$nodeId}");
            }
        }
    }

    protected function resolveLookaheadItems()
    {
        foreach ($this->syntax as $nodeId => &$nodeSyntax) {
            $this->resolveLookaheadNode($nodeId, $nodeSyntax);
        }
    }

    protected function resolveLookaheadNode(string $nodeId, SyntaxItem $nodeSyntax, int $laLevel = 1)
    {
        foreach ($nodeSyntax->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                if ($valueItem->hasMultipleNodeIds()) {
                    // echo "Resolving '$nodeId' [{$typeItem->getType()} -> '{$valueItem->getValue()}'] ($laLevel)\n";
                    // This node cannot be resolved with current k lookahead level
                    if ($laLevel >= $this->maxK) {
                        $this->grammarError($nodeId, "Required lookahead for node '$nodeId' is higher than maximum K allowed ({$this->maxK})");
                    }

                    // Go a step forward
                    $nextStepSyntax = new SyntaxItem();

                    foreach ($valueItem->getNodeIds() as $ownerId => $id_l) {
                        foreach ($id_l as $id) {
                            // echo "  Adding '$id' ($ownerId) to '$nodeId'\n";
                            $branchSyntax = $this->nextItems[$id];
                            // $branchSyntax->dump(1);
                            $nextStepSyntax->mergeItem($branchSyntax, $ownerId);
                        }
                    }

                    // Check if the lookahead requirement is already solved
                    if ($nextStepSyntax->isUnresolved()) {
                        // The number of different values+ownerIds is still not enough
                        $this->resolveLookaheadNode($nodeId, $nextStepSyntax, $laLevel + 1);
                    }

                    $valueItem->setNext($nextStepSyntax);
                }
            }
        }
    }

    protected function addNextAlias(DOMElement $node, string $alias)
    {
        $nodeId = $node->getAttribute("nodeId");
        // echo "  ADD ALIAS: $nodeId += '$alias'\n";
        $this->nextAlias[$nodeId][$alias] = $alias;
    }

    protected function addNextItem(DOMElement $node, SyntaxItem $value)
    {
        $nodeId = $node->getAttribute("nodeId");
        // echo "  ADD ITEM: $nodeId\n";
        // $value->dump(1);
        $this->nextItems[$nodeId]->mergeItem($value);
    }

    /**
     * @param DOMElement $node
     * @return SyntaxItem
     */
    protected function getFirstSyntax(DOMElement $node): SyntaxItem
    {
        $nodeId = $node->getAttribute("nodeId");

        if (!isset($this->firstItems[$nodeId])) {
            $this->grammarError($node, "Node '$nodeId' first syntax is not resolved!");
        }

        return $this->firstItems[$nodeId];
    }

    private function findContainingRule(DOMElement $node)
    {
        if ($node->tagName == Type::RULE) {
            $name = $node->getAttribute("name");
        } else {
            $name = $this->findContainingRule($node->parentNode);
        }
        return $name;
    }

    /**
     * @param DOMElement|string $node
     * @param string $message
     */
    protected function grammarError($node, string $message)
    {
        if (is_string($node)) {
            $node = $this->dom->getElementById($node);
        }

        $ruleName = $this->findContainingRule($node);
        $this->grammar->setColor(true);
        $this->grammar->setErrorTokenId($node->getAttribute("nodeId"));
        $this->grammar->process();

        $text = $this->grammar->getRuleText($ruleName);

        Log::error("-------------------");
        Log::error($text);
        Log::error("-------------------");

        Log::critical($node->getAttribute("position") . ": {$message}");
    }

}