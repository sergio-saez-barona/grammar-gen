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
use Ssaezba\GrammarGen\Grammar\BaseKeyword;
use Ssaezba\GrammarGen\Contracts\PhpCodeInterface;
use Ssaezba\AppSupport\Support\Facades\Log;

class PhpKeyword extends BaseKeyword implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct() {
        parent::__construct();
    }

    public function addConstant(TextBlock $text): void
    {
        $text->addConst("k_{$this->getValue()}", $this->getValue(), true, true);
    }

    private function getKeywordConstant(): string
    {
        return "Keywords::K_" . strtoupper($this->getValue());
    }

    public function addElementCode(TextBlock $code, string $nodeVar)
    {
        Log::debug("CODE: Keyword {$this->getNodeId()} ({$this->getValue()})");

        $code->addSentence("\$stream->expect(Token::IDENT, {$this->getKeywordConstant()})");
        PhpHelper::addNameCode($code, $this->getGrammar()->getCurrentRule(), $this);
    }
}
