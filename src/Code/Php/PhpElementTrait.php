<?php

namespace Ssaezba\GrammarGen\Code\Php;

trait PhpElementTrait
{
    public function getGrammar() : PhpGrammar
    {
        return parent::getGrammar();
    }

    public function getName(): string
    {
        return PhpHelper::identToType(parent::getName());
    }

}