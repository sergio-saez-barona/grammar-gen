<?php

namespace Ssaezba\GrammarGen\Output;

use Ssaezba\GrammarGen\Syntax\SyntaxTable;
use Ssaezba\AppSupport\Contracts\Config;

abstract class CodeBuilder
{
    abstract function run(\DOMDocument $dom, SyntaxTable $syntax, Config $config, array $catalog);
}