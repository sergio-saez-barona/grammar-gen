<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Model\Grammar;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;

class BaseGrammar extends Grammar implements GrammarElementInterface
{

    function __construct() {
        parent::__construct();
    }

    public function getFirstRule() : ?BaseRule
    {
        $rules = $this->getRules();
        return reset($rules);
    }

}
