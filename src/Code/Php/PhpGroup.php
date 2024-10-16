<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseGroup;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\Support\Facades\Log;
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
