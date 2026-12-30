<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\GrammarGen\Grammar\BaseSymbol;
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
use Ssaezba\GrammarGen\Input\Token;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpSymbol extends BaseSymbol implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        Log::debug("CODE: Symbol {$this->getNodeId()} ({$this->getValue()})");

        $code->addSentence("\$stream->expect(Token::SYMBOL, '" . PhpHelper::escapeSingleQuoted($this->getValue()) . "')");
        PhpHelper::addNameCode($code, $this->getGrammar()->getCurrentRule(), $this);
    }

}
