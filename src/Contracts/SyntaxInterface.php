<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Contracts;

use Ssaezba\GrammarGen\Model\Grammar;

interface SyntaxInterface
{
    public function setModel(array $model): void;

    public function setGrammar(Grammar $grammar): void;
    public function create(string $element): object;
}