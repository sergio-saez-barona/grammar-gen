<?php

namespace Ssaezba\GrammarGen\Facades;

use Ssaezba\GrammarGen\Contracts\GrammarInterface;
use Ssaezba\AppSupport\Support\Facades\Facade;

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