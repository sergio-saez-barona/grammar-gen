<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Contracts;

interface ParserInterface
{
    public function parseFile(string $filename, bool $debug = false): ?\DOMDocument;
    public function getCatalog(): array;
}