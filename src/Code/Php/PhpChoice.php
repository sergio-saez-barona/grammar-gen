<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseChoice;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpChoice extends BaseChoice implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $code->addCommentLine("*** CHOICE {$this->getNodeId()} ***");
        $code->addNewLine();
    }
}
