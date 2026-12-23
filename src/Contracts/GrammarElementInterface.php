<?php

namespace Ssaezba\Grammar\Contracts;

use Ssaezba\Grammar\Grammar\SyntaxTree\NextItem;
use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxItem;

interface GrammarElementInterface
{
    public function computeSyntaxItem(): SyntaxItem;

    public function computeNextItem(NextItem $selfItem): void;

    public function resolveConflicts(): void;
}