<?php

namespace Ssaezba\Grammar\Contracts;

use Ssaezba\Grammar\Grammar\SyntaxTree\SyntaxTree;

interface GrammarInterface
{
    public function getSyntaxTree(): SyntaxTree;
}