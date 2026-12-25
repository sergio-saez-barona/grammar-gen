<?php

namespace Ssaezba\GrammarGen\Contracts;

use Ssaezba\GrammarGen\Model\Grammar;

interface SyntaxInterface
{
    public function setModel(array $model): void;

    public function setGrammar(Grammar $grammar): void;
    public function create(string $element): object;
}