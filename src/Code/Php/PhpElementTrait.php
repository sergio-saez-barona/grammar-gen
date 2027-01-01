<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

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