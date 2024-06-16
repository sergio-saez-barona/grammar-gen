<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseSequence;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpSequence extends BaseSequence implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar)
    {
        $code->addCommentLine("*** SEQUENCE {$this->getNodeId()} ***");
        foreach ($this->getChildren() as $child) {
            $child->addElementCode($code, $nodeVar);
        }
    }

}
