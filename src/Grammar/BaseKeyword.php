<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Keyword;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseKeyword extends Keyword implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

}
