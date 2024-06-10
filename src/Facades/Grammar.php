<?php

namespace ItiCps\IGrammar\Facades;

use ItiCps\IGrammar\Contracts\GrammarInterface;
use ItiCps\Support\Facades\Facade;

/**
 * @method static loadModel(string $model)
 * @method static create(string $element) : object
 */
class Grammar extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return GrammarInterface::class;
    }

}