<?php

namespace ItiCps\IGrammar\Contracts;

interface GrammarInterface
{
    public function loadModel(string $model) ;
    public function create(string $element) : object;
}