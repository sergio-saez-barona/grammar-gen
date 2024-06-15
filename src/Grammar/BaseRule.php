<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Rule;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseRule extends Rule implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
