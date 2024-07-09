<?php

namespace ItiCps\IGrammar\Contracts;

use ItiCps\Code\Core\TextBlock;

interface PhpCodeInterface
{
    public function addElementCode(TextBlock $code, string $nodeVar);
}