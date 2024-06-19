<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseToken;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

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
        $varName = PhpHelper::identToVar(parent::getName());

        $code->addSentence("\${$varName} = \$stream->expect({$this->getTokenConstant()})->getValue()");
        PhpHelper::addAssignCode($code, $this->getGrammar()->getCurrentRule(), $this);
        $code->addNewLine();
    }

}
