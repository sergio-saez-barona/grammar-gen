<?php

namespace ItiCps\IGrammar\Facades;

use ItiCps\IGrammar\Contracts\GrammarInterface;
use ItiCps\Support\Facades\Facade;

/**
 * @method static getSyntaxTree(): SyntaxTree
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