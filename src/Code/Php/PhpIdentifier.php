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
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
use Ssaezba\GrammarGen\Grammar\BaseIdentifier;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpIdentifier extends BaseIdentifier implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        return PhpHelper::identToType(parent::getValue());
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        Log::debug("CODE: Identifier {$this->getNodeId()} ({$this->getValue()})");

        /** @var PhpRule $rule */
        $rule = $this->getGrammar()->findInRules($this->getValue());

        $varName = PhpHelper::identToVar(parent::getName());
        if ($rule->isVoid()) {
            $code->addSentence("\$this->parse{$this->getValue()}()");
        } elseif ($rule->isReference()) {
            $code->addSentence("\$this->parse{$this->getValue()}(\${$nodeVar})");
        } elseif ($this->getName()) {
            $code->addSentence("\${$varName} = \$this->parse{$this->getValue()}()");
            PhpHelper::addAssignCode($code, $this->getGrammar()->getCurrentRule(), $this);
        } else {
            $code->addSentence("\$this->parse{$this->getValue()}()");
        }
    }
}
