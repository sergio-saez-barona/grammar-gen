<?php

namespace ItiCps\IGrammar\Contracts;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxTree;

interface GrammarInterface
{
    public function getSyntaxTree(): SyntaxTree;
}