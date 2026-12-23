<?php

namespace Ssaezba\Grammar\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\Grammar\Grammar\BaseGroup;
use Ssaezba\Grammar\Contracts\PhpCodeInterface;
use Ssaezba\AppSupport\Support\Facades\Log;
use Psr\Log\LogLevel;

class PhpGroup extends BaseGroup implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        Log::debug("CODE: Group {$this->getNodeId()}");
        Log::incTab(LogLevel::DEBUG);

        $this->getChild()->addElementCode($code, $nodeVar);

        Log::decTab(LogLevel::DEBUG);
    }
}
