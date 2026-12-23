<?php

namespace Ssaezba\Grammar\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\Grammar\Grammar\BaseOption;
use Ssaezba\Grammar\Contracts\PhpCodeInterface;
use Ssaezba\AppSupport\Support\Facades\Log;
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
