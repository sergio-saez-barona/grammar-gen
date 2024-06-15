<?php

namespace ItiCps\IGrammar\Output\Php;

use ItiCps\Code\Core\Directory;
use ItiCps\Code\Php\PhpClass;
use ItiCps\IGrammar\Code\Php\PhpGrammar;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\Support\Facades\Log;

class PhpBaseClass
{
    protected PhpGrammar $grammar;
    protected string $name;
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
        $file = $directory->addFile($this->name, $namespace);
        $this->body = $file->addClass($this->name);
        if ($baseClass) {
            $this->body->setSuperclass("\\ItiCps\\Input\\Parser\\{$this->name}Base");
        }
    }
}