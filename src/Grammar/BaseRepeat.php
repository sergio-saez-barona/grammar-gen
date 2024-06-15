<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Repeat;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseRepeat extends Repeat implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
