<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\TokenDefinition;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseTokenDefinition extends TokenDefinition implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
