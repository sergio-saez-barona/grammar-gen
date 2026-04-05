<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseOption;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\Support\Facades\Log;
use Psr\Log\LogLevel;

class PhpOption extends BaseOption implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        Log::debug("CODE: Option {$this->getNodeId()}");
        Log::incTab(LogLevel::DEBUG);

        $cond = PhpCondition::getSyntaxCondition($this->getConditionSyntaxItem());
        $option = $code->addIf($cond);

        $this->getChild()->addElementCode($option, $nodeVar);

        Log::decTab(LogLevel::DEBUG);
    }

}
