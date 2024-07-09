<?php

namespace ItiCps\IGrammar\Contracts;

interface SyntaxInterface
{
    public function setModel(array $model): void;

    public function create(string $element): object;
}