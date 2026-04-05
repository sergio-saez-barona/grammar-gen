<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\IGrammar\Grammar\BaseIdentifier;
use ItiCps\Support\Facades\Log;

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
        if ($rule->isReference()) {
            $code->addSentence("\$this->parse{$this->getValue()}(\${$nodeVar})");
        } elseif ($this->getName()) {
            $code->addSentence("\${$varName} = \$this->parse{$this->getValue()}()");
            PhpHelper::addAssignCode($code, $this->getGrammar()->getCurrentRule(), $this);
        } else {
            $code->addSentence("\$this->parse{$this->getValue()}()");
        }
    }
}
