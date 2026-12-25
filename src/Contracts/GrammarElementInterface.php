<?php

namespace Ssaezba\GrammarGen\Contracts;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\NextItem;
use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxItem;

interface GrammarElementInterface
{
    public function computeSyntaxItem(): SyntaxItem;

    public function computeNextItem(NextItem $selfItem): void;

    public function resolveConflicts(): void;
}