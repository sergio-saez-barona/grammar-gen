<?php

namespace ItiCps\IGrammar\Contracts;

use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;

interface GrammarElementInterface
{
    public function computeSyntaxItem(): SyntaxItem;
}