<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\IGrammar\Grammar\BaseChoice;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpChoice extends BaseChoice implements PhpCodeInterface
{

    function __construct() {
        parent::__construct();
    }

}
