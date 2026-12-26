<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Output;

use Ssaezba\GrammarGen\Syntax\SyntaxTable;
use Ssaezba\AppSupport\Contracts\Config;

abstract class CodeBuilder
{
    abstract function run(\DOMDocument $dom, SyntaxTable $syntax, Config $config, array $catalog);
}