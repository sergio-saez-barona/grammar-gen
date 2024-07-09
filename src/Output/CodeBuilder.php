<?php

namespace ItiCps\IGrammar\Output;

use ItiCps\IGrammar\Syntax\SyntaxTable;
use ItiCps\Contracts\Config;

abstract class CodeBuilder
{
    abstract function run(\DOMDocument $dom, SyntaxTable $syntax, Config $config, array $catalog);
}