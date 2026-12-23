<?php

namespace Ssaezba\Grammar\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\Grammar\Grammar\BaseSequence;
use Ssaezba\Grammar\Contracts\PhpCodeInterface;
use Ssaezba\AppSupport\Support\Facades\Log;
use Psr\Log\LogLevel;

class PhpSequence extends BaseSequence implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar)
    {
        Log::debug("CODE: Sequence {$this->getNodeId()}");
        Log::incTab(LogLevel::DEBUG);

        $first = true;
        foreach ($this->getChildren() as $child) {
            if (!$first) {
                $code->addNewLine();
            }
            $child->addElementCode($code, $nodeVar);
            $first = false;
        }

        Log::decTab(LogLevel::DEBUG);
    }

}
