<?php

namespace IGrammar\Lang;

use ItiCps\Contracts\Config;

abstract class CodeBuilder
{
    abstract function run(\DOMDocument $dom, Config $config, array $catalog);
}