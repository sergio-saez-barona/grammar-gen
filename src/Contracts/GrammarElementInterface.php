<?php

namespace ItiCps\IGrammar\Contracts;

use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;

interface GrammarElementInterface
{
    public function computeSyntaxItem(): SyntaxItem;

    public function computeNextItem(NextItem $selfItem): void;

    public function resolveConflicts(): void;
}