<?php

namespace Ssaezba\Grammar\Contracts;

use Ssaezba\PhpFastCode\Core\TextBlock;

interface PhpCodeInterface
{
    public function addElementCode(TextBlock $code, string $nodeVar);
}