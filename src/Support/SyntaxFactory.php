<?php

namespace Ssaezba\GrammarGen\Support;

use Ssaezba\GrammarGen\Contracts\SyntaxInterface;
use Ssaezba\GrammarGen\Model\Grammar;
use Ssaezba\GrammarGen\Model\SyntaxNode;
use Ssaezba\AppSupport\Support\Facades\Log;

class SyntaxFactory implements SyntaxInterface
{
    private array $classes = [];
    private ?Grammar $grammar = null;

    public function setModel(array $model): void
    {
        $this->classes = $model;
    }

    public function setGrammar(Grammar $grammar): void
    {
        $this->grammar = $grammar;
    }

    public function create(string $element): object
    {
        if (!isset($this->classes[$element])) {
            Log::critical("Element '$element' not found in current model!");
        }

        $element = new $this->classes[$element]();

        if ($element instanceof SyntaxNode) {
            $this->grammar->addToNodes($element);
        }

        return $element;
    }
}