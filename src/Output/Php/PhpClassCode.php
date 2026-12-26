<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Output\Php;

use Ssaezba\PhpFastCode\Core\Directory;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpFile;
use Ssaezba\GrammarGen\Code\Php\PhpGrammar;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpClassCode
{
    protected PhpGrammar $grammar;
    protected string $name;
    protected PhpFile $file;
    protected PhpClass $body;

    /**
     * @param BaseGrammar $grammar
     * @param string $name
     */
    public function __construct(BaseGrammar $grammar, string $name)
    {
        if ($grammar instanceof PhpGrammar) {
            $this->grammar = $grammar;
        } else {
            Log::critical("PhpGrammar expected!");
        }

        $this->name = $name;
    }

    public function init(Directory $directory, string $namespace, bool $baseClass = true): void
    {
        $this->file = $directory->addFile($this->name, $namespace);
        $this->file->addTextBlock()->as("imports");

        $this->body = $this->file->addClass($this->name);
        if ($baseClass) {
            $this->body->setSuperclass("\\Ssaezba\\ParserSupport\\{$this->name}Base");
        }
    }

    /**
     * Sorts the grammar elements by their location in the grammar file (line and column)
     *
     * @param \Ssaezba\ParserSupport\ParserNode[] $elements
     */
    protected static function sortByLocation(array &$elements): void
    {
        uasort($elements, fn($a, $b) => [$a->getTokenLine(), $a->getTokenColumn()]
            <=> [$b->getTokenLine(), $b->getTokenColumn()]);
    }
}
