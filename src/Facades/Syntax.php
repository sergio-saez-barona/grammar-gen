<?php

namespace ItiCps\IGrammar\Facades;

use ItiCps\IGrammar\Contracts\SyntaxInterface;
use ItiCps\IGrammar\Model\Grammar;
use ItiCps\Support\Facades\Facade;

/**
 * @method static setModel(array $model) : void
 * @method static setGrammar(Grammar $grammar) : void
 * @method static create(string $element) : object
 */
class Syntax extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return SyntaxInterface::class;
    }

}