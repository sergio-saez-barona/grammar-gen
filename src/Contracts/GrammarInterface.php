<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Contracts;

use Ssaezba\GrammarGen\Grammar\SyntaxTree\SyntaxTree;

interface GrammarInterface
{
    public function getSyntaxTree(): SyntaxTree;
}