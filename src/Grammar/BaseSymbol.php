<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Symbol;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseSymbol extends Symbol implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
