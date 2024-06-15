<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Sequence;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseSequence extends Sequence implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
