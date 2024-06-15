<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseKeyword;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpKeyword extends BaseKeyword implements PhpCodeInterface
{

    function __construct() {
        parent::__construct();
    }

    public function addConstant(TextBlock $text): void
    {
        $text->addConst("k_{$this->getValue()}")->setValue("\"{$this->getValue()}\"");
    }

}
