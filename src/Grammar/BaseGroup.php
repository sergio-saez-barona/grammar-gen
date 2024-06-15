<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Group;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseGroup extends Group implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
