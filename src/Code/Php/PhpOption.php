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
use Ssaezba\GrammarGen\Grammar\BaseOption;
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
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
