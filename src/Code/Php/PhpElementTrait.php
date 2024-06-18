<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Utilities\Str;

trait PhpElementTrait
{
    public function getGrammar() : PhpGrammar
    {
        return parent::getGrammar();
    }

    public function getName(): string
    {
        return $this->identToType(parent::getName());
    }

    private function identToType(string $ident): string
    {
        return Str::studly(str_replace("_", " ", $ident));
    }
}