<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseGroup;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpGroup extends BaseGroup implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $code->addCommentLine("*** GROUP {$this->getNodeId()} ***");
        $this->getChild()->addElementCode($code, $nodeVar);
    }
}
