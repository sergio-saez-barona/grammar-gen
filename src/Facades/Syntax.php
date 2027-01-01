<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Facades;

use Ssaezba\GrammarGen\Contracts\SyntaxInterface;
use Ssaezba\GrammarGen\Model\Grammar;
use Ssaezba\AppSupport\Support\Facades\Facade;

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