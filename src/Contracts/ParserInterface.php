<?php

namespace IGrammar\Contracts;

interface ParserInterface
{
    public function parseFile(string $filename, bool $debug = false): ?\DOMDocument;
    public function getCatalog(): array;
}