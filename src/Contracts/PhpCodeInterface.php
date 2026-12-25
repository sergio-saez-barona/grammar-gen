<?php

namespace Ssaezba\GrammarGen\Contracts;

use Ssaezba\PhpFastCode\Core\TextBlock;

interface PhpCodeInterface
{
    public function addElementCode(TextBlock $code, string $nodeVar);
}