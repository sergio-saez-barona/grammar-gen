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
    protected DOMDocument $dom;

    /** @var DOMVisitor */
    protected DOMVisitor $process;

    /** @var DOMXPath */
    protected DOMXPath $xpath;

    /** @var SyntaxItem[] */
    protected array $rules = [];

    /** @var SyntaxItem[] */
    protected array $syntax = [];

    /** @var SyntaxItem[] */
    protected array $firstItems = [];

    /** @var ParserGrammar */
    protected ParserGrammar $grammar;

    protected int $maxK = 1;

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
        $this->xpath = new DOMXPath($dom);
        $this->maxK = Config::get("code.options.max-k");

        $this->grammar = new ParserGrammar($dom);
    }

    public function computeSyntax(): void
    {
        $this->checkRepeatedRules();
        $this->resolveInitialSyntax();
        $this->setFirstItems();
        $this->initNextItems();
        $this->resolveNextSyntax();

        $this->markConditionalAndRepeatItems();

        $this->resolveLookaheadItems();
        // $this->printNodeSyntax();

        foreach ($this->syntax as $nodeId => $item) {
            Log::debug("** Node: $nodeId");
            $item->dump();
        }
    }

    /**
     * @param string $name
     * @return SyntaxItem|null
     */
    public function findRuleSyntax(string $name): ?SyntaxItem
    {
        return $this->rules[$name] ?? null;
    }

    public function findNodeSyntax(DOMElement $node): SyntaxItem
    {
        $nodeId = $node->getAttribute("nodeId");

        if (!isset($this->syntax[$nodeId])) {
            Log::critical($node->getAttribute("position") . ": Node '$nodeId' is not resolved!");
        }

        return $this->syntax[$nodeId];
    }

    public function nodeInfo(DOMElement $node, bool $extended = true): string
    {
        $nodeId = $node->getAttribute('nodeId');
        $nodeTag = strtoupper($node->tagName);

        $value = "";
        if ($extended) {
            $value = ($node->hasAttribute("value")) ?
                " : <" . $node->getAttribute("value") . ">" :
                (($node->hasAttribute("name")) ? " : [" . $node->getAttribute("name") . "]" : "");
        }

        return "$nodeTag ($nodeId)$value";
    }

    protected function setNodeSyntax(DOMElement $node, ?SyntaxItem $value): void
    {
        $nodeId = $node->getAttribute("nodeId");

        $this->syntax[$nodeId] = (!is_null($value)) ? clone $value : null;
    }

    protected function mergeNodeSyntax(DOMElement $node, ?SyntaxItem $value): void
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

            $rule = $this->findRuleNode($node, $name);

            Log::debug("BEGIN required Rule '$name' ($nodeId)");
            Log::incTab(LogLevel::DEBUG);

            // Resolve the rule syntax first
            $this->process->visit($rule, "initialSyntax");

            Log::decTab(LogLevel::DEBUG);
            Log::debug("END required Rule '$name' ($nodeId)");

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
     * @return void
     */
    protected function checkRepeatedRules(): void
    {
        $ruleNode = [];
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $name = $rule->getAttribute("name");
            if (isset($ruleNode[$name])) {
                Log::critical($rule->getAttribute("position") . ": Rule '$name' is already defined in '".
                    $ruleNode[$name]->getAttribute("position") ."'");
            }
            $ruleNode[$name] = $rule;
        }
    }

    /**
     * Resolve the initial syntax items for each grammar node.
     * It considers it is a LL(1) grammar.
     * Otherwise, the required additional syntax info is computed in another step.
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

            Log::debug("BEGIN initial Rule '$name'");
            Log::incTab(LogLevel::DEBUG);

            // This rule is in-progress
            $this->rules[$name] = null;
            $this->process->visit($rule, "initialSyntax");

            Log::decTab(LogLevel::DEBUG);
            Log::debug("END initial Rule '$name'");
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
                $name = $ident->getAttribute("value") . " ($nodeId)";
                Log::debug("RESOLVE pending IDENTIFIER '$name'");

                $value = $ident->getAttribute("value");
                if (!isset($this->rules[$value])) {
                    Log::critical($ident->getAttribute("position") . ": Rule '$value' not found!");
                }
                $this->syntax[$nodeId] = $this->rules[$value];
            }
        } // endfor
    }

    /**
     * After computing initial syntax items, these are established as the firstItems.
     * Clone is used as the syntax items are going to be modified if a LL(k) is required.
     */
    protected function setFirstItems(): void
    {
        foreach ($this->syntax as $nodeId => $item) {
            $this->firstItems[$nodeId] = clone $item;
        }
    }

    protected function initNextItems(): void
    {
        foreach ($this->syntax as $nodeId => $syntax) {
            $this->nextAlias[$nodeId] = [];
            $this->nextItems[$nodeId] = new SyntaxItem();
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

    protected function showAliases(): void
    {
        foreach ($this->nextAlias as $nodeId => $list) {
            if (!empty($list)) {
                Log::debug("GET ALIAS {$nodeId}");
                Log::incTab(LogLevel::DEBUG);
                foreach ($list as $aliasId => $alias) {
                    Log::debug($this->nodeInfo($alias));
                }
                Log::decTab(LogLevel::DEBUG);
            }

            if (!empty($this->nextItems[$nodeId])) {
                Log::debug("GET NEXT {$nodeId}");
                Log::incTab(LogLevel::DEBUG);
                $this->nextItems[$nodeId]->dump();
                Log::decTab(LogLevel::DEBUG);
            }
        }
    }

    protected function resolveNextAliases(): void
    {
        ksort($this->nextAlias);

        Log::debug("\n#### ALIAS Initial status");
        $this->showAliases();

        $round = 0;
        do {
            $progress = false;
            $pending = false;
            foreach ($this->nextAlias as $nodeId => $list) {
                if (!empty($list)) {
                    foreach ($list as $aliasId => $alias) {
                        // If the alias is already solved
                        if (empty($this->nextAlias[$aliasId])) {
                            Log::debug("ALIAS: {$nodeId} resolving " . $this->nodeInfo($alias));
                            // The next item of my alias is my next item
                            $this->nextItems[$nodeId]->mergeItem($this->nextItems[$aliasId]);
                            // Remove the alias, as it is already resolved
                            unset($this->nextAlias[$nodeId][$aliasId]);
                            $progress = true;
                        } else if (!in_array($alias->tagName, [Type::RULE, Type::IDENTIFIER]) && !empty($this->nextAlias[$aliasId])) {
                            Log::debug("ALIAS: {$nodeId} simplify " . $this->nodeInfo($alias));
                            unset($this->nextAlias[$nodeId][$aliasId]);
                            $progress = true;

                            // The aliases of your alias are your aliases :-D
                            foreach ($this->nextAlias[$aliasId] as $id => $node) {
                                Log::debug("  {$nodeId} <- " . $this->nodeInfo($node));
                                $this->nextAlias[$nodeId][$id] = $node;
                            }

                        }
                    }

                    if (!empty($this->nextAlias[$nodeId])) {
                        $pending = true;
                    }
                }
            }

            $round++;
            Log::debug("\n#### Resolving aliases. Round $round");
            $this->showAliases();
        } while ($pending && $progress);

        // Check note referenced aliases
        $referenced = [];
        foreach ($this->nextAlias as $nodeId => $list) {
            if (!empty($list)) {
                foreach ($list as $aliasId => $alias) {
                    $referenced[$aliasId] = true;
                }
            }
        }

        // Remove unreferenced aliases
        foreach ($this->nextAlias as $nodeId => $list) {
            if (!isset($referenced[$nodeId])) {
                unset($this->nextAlias[$nodeId]);
            }
        }

        Log::debug("\n#### Clean up aliases");
        $this->showAliases();

        // Replace identifiers
        foreach ($this->nextAlias as $nodeId => $list) {
            if (!empty($list)) {
                foreach ($list as $aliasId => $alias) {
                    if ($alias->tagName == Type::RULE) {
                        // Remove the rules alias by the rules items
                        $this->nextItems[$nodeId]->mergeItem($this->nextItems[$aliasId]);
                        unset($this->nextAlias[$nodeId][$aliasId]);
                    }
                }
            }
        }

        Log::debug("\n#### Removing aliases");
        $this->showAliases();

        $resolved = true;

        // Replace identifiers
        foreach ($this->nextAlias as $nodeId => $list) {
            if (!empty($list)) {
                if (!str_starts_with($nodeId, Type::RULE)) {
                    $resolved = false;
                }
            }
        }

        if (!$resolved) {
            Log::warning("Next items resolution is blocked");
            Log::critical("Not implemented yet!");
        }
    }

    protected function markConditionalAndRepeatItems(): void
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

    protected function resolveLookaheadItems(): void
    {
        foreach ($this->syntax as $nodeId => &$nodeSyntax) {
            $this->resolveLookaheadNode($nodeId, $nodeSyntax);
        }
    }

    protected function resolveLookaheadNode(string $nodeId, SyntaxItem $nodeSyntax, int $laLevel = 1): void
    {
        foreach ($nodeSyntax->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                if ($valueItem->hasMultipleNodeIds()) {
                    Log::debug("Resolving '$nodeId' [{$typeItem->getType()} -> '{$valueItem->getValue()}'] ($laLevel)\n");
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

    /**
     * @param DOMElement|string $node
     * @param string $message
     */
    protected function grammarError($node, string $message): void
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

    private function findContainingRule(DOMElement $node)
    {
        if ($node->tagName == Type::RULE) {
            $name = $node->getAttribute("name");
        } else {
            $name = $this->findContainingRule($node->parentNode);
        }
        return $name;
    }

    private function findRuleNode(DOMElement $node, string $name): DOMElement
    {
        $nodeList = $this->xpath->query("/syntax/rule[@id='$name']");
        if ($nodeList->count() == 0) {
            Log::critical($node->getAttribute("position") . ": Rule '$name' not found!");
        }

        /** @var DOMElement $rule */
        return $nodeList->item(0);
    }
}