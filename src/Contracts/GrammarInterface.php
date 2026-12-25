<?php

namespace Ssaezba\GrammarGen\Contracts;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxTree;

interface GrammarInterface
{
    public function getSyntaxTree(): SyntaxTree;
}