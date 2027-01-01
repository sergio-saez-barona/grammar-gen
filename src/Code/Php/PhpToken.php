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
use Ssaezba\GrammarGen\Grammar\BaseToken;
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
use Ssaezba\AppSupport\Support\Facades\Log;
use Psr\Log\LogLevel;

class PhpToken extends BaseToken implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    private function getTokenConstant(): string
    {
        return "Token::" . strtoupper($this->getValue());
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        Log::debug("CODE: Token {$this->getNodeId()} ({$this->getValue()})");

        $varName = PhpHelper::identToVar(parent::getName());

        $code->addSentence("\${$varName} = \$stream->expect({$this->getTokenConstant()})->value");
        PhpHelper::addAssignCode($code, $this->getGrammar()->getCurrentRule(), $this);
    }

}
