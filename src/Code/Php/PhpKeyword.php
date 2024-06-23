<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseKeyword;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpKeyword extends BaseKeyword implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addConstant(TextBlock $text): void
    {
        $text->addConst("k_{$this->getValue()}")->setValue("\"{$this->getValue()}\"");
    }

    private function getKeywordConstant(): string
    {
        return "Keywords::K_" . strtoupper($this->getValue());
    }

    public function addElementCode(TextBlock $code, string $nodeVar)
    {
        $code->addSentence("\$stream->expect(Token::IDENT, {$this->getKeywordConstant()})");
        PhpHelper::addNameCode($code, $this->getGrammar()->getCurrentRule(), $this);
    }
}
