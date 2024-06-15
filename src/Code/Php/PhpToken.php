<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\IGrammar\Grammar\BaseToken;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpToken extends BaseToken implements PhpCodeInterface
{

    function __construct() {
        parent::__construct();
    }

}
