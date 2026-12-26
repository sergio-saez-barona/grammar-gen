<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Grammar;

use Ssaezba\GrammarGen\Model\TokenDefinition;
use Ssaezba\GrammarGen\Contracts\GrammarElementInterface;

class BaseTokenDefinition extends TokenDefinition
{

    function __construct() {
        parent::__construct();
    }

}
