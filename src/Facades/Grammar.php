<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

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