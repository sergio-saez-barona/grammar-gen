<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Option;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseOption extends Option implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
