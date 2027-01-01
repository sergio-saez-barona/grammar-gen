<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\GrammarGen\Grammar\BaseRepeat;
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
use Ssaezba\AppSupport\Support\Facades\Log;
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
