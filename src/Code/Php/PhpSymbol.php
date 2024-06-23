<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Grammar\BaseSymbol;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\IGrammar\Input\Token;

class PhpSymbol extends BaseSymbol implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $code->addSentence("\$stream->expect(Token::SYMBOL, '{$this->getValue()}')");
        PhpHelper::addNameCode($code, $this->getGrammar()->getCurrentRule(), $this);
    }

}
