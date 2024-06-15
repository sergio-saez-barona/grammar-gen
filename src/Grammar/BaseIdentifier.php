<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Identifier;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseIdentifier extends Identifier implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
