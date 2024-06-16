<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseOption;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpOption extends BaseOption implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $code->addCommentLine("*** OPTION {$this->getNodeId()} ***");

        $cond = "/* TODO */";
        $option = $code->addIf($cond);

        $this->getChild()->addElementCode($option, $nodeVar);
    }

}
