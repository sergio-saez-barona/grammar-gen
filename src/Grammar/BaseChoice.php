<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Choice;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseChoice extends Choice implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
