<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\IGrammar\Grammar\BaseChoice;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;

class PhpChoice extends BaseChoice implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        $conditionSyntax = $this->getConditionSyntaxItem();
        if (!is_null($conditionSyntax)) {
            $cond = PhpCondition::getSyntaxCondition($conditionSyntax);
            $choice = $code->addIf($cond);
            $expectedTokens = "";
        } else {
            $choice = $code;
            $choiceSyntax = $this->getGrammar()->getSyntaxTree()->getItemSyntax($this->getNodeId());
            $expectedTokens = $this->getExpectedTokens($choiceSyntax);
        }

        $optionNodes = [];
        $textBlocks = [];
        foreach ($this->getChildren() as $childNode) {
            $code = CodeFactory::createTextBlock();
            /** @var PhpCodeInterface $childNode */
            $childNode->addElementCode($code, $nodeVar);

            $optionNodes[$childNode->getNodeId()] = [$childNode->getNodeId()];
            $textBlocks[$childNode->getNodeId()] = $code;
        }

        PhpSelect::insertChoiceCode($choice, $this->getGrammar()->getSyntaxTree(),
            $optionNodes, $textBlocks, $expectedTokens);
    }

    private function getExpectedTokens(SyntaxItem $syntaxItem): string
    {
        $token_l = [];

        foreach ($syntaxItem->getTypeItems() as $typeItem) {
            foreach ($typeItem->getValueItems() as $valueItem) {
                $token_l[] = $valueItem->getValue();
            }
        }

        return "'" . implode("' | '", $token_l) . "'";
    }

}
