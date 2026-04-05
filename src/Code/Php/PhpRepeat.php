<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseRepeat;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class PhpRepeat extends BaseRepeat implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        Log::debug("CODE: Repeat {$this->getNodeId()}");
        Log::incTab(LogLevel::DEBUG);

        $cond = PhpCondition::getSyntaxCondition($this->getConditionSyntaxItem());
        if ($this->getMin() == 0) {
            $loop = $code->addWhile($cond);
        } else {
            $loop = $code->addDo($cond);
        }

        $this->getChild()->addElementCode($loop, $nodeVar);

        Log::decTab(LogLevel::DEBUG);
    }
}
