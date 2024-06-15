<?php

namespace ItiCps\IGrammar\Support;

use ItiCps\IGrammar\Contracts\SyntaxInterface;
use ItiCps\Support\Facades\Log;

class SyntaxFactory implements SyntaxInterface
{
    private array $classes = [];

    public function setModel(array $model): void
    {
        $this->classes = $model;
    }

    public function create(string $element): object
    {
        if (!isset($this->classes[$element])) {
            Log::critical("Element '$element' not found in current model!");
        }

        return new $this->classes[$element]();
    }
}