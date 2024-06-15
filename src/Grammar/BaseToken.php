<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Token;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseToken extends Token implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
