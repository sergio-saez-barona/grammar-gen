<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseRepeat;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpRepeat extends BaseRepeat implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $code->addCommentLine("*** REPEAT {$this->getNodeId()} ***");

        $cond = "/* TODO */";
        if ($this->getMin() == 0) {
            $loop = $code->addDo($cond);
        } else {
            $loop = $code->addWhile($cond);
        }

        $this->getChild()->addElementCode($loop, $nodeVar);
    }
}
