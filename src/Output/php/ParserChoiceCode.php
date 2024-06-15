<?php


namespace ItiCps\IGrammar\Output\php;

use ItiCps\IGrammar\Syntax\TokenTypeItem;
use ItiCps\IGrammar\Syntax\TokenValueItem;
use ItiCps\IGrammar\Syntax\SyntaxItem;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Support\Facades\Log;

trait ParserChoiceCode
{
    protected $choiceLevel = 0;
    protected $choiceTested = false;

    protected $pendingValue = null;
    protected $typeChecked = false;

    /**
     * @param SyntaxItem $syntaxItem
     * @return mixed
     */
    protected function getChoiceCode(SyntaxItem $syntaxItem): TextBlock
    {
        if ($syntaxItem->hasMultipleTypes()) {
            $this->typeChecked = false;
            $code = $this->getChoiceMultipleTypeItem($syntaxItem);
        } else {
            $types_l = $syntaxItem->getTypeItems();
            $typeItem = reset($types_l);
            $code = $this->getChoiceSingleTypeItem($typeItem);
        }

        return $code;
    }

    protected function getChoiceSingleTypeItem(TokenTypeItem $typeItem): TextBlock
    {
        $pendingValue = false;

        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        if (!is_null($this->pendingValue) && $typeItem->getType() == TokenTypeItem::KEYWORD) {
            // Process pending value before entering in recursion
            // It is only for IDENT to be processed jointly with the KEYWORD type
            $defaultCode = $this->getValueCode($this->pendingValue);

            $this->pendingValue = null;
            $pendingValue = true;
        } else {
            $expected = $typeItem->toString();
            $defaultCode = "\$stream->unexpectedToken(\$stream->look({$this->choiceLevel}), \"{$expected}\");";
        }

        $values_l = $typeItem->getValueItems();

        if ($typeItem->getType() != TokenTypeItem::TOKENID && !$this->typeChecked) {
            $typeCondition = $this->getTypeCondition($typeItem);
            $typeCode = $code->addIf($typeCondition, true);

            $rootCode = $typeCode;

            $typeCode->at("else")->addText($defaultCode);
        } else {
            $this->typeChecked = false;
            $rootCode = $code;
        }

        if ($typeItem->hasMultipleValues()) {
            $switchCondition = $this->getSwitchCondition($typeItem);
            $choiceCode = $rootCode->addSwitch($switchCondition);

            $lastCode = "";
            $lastCase = null;
            foreach ($values_l as $valueItem) {
                $value = $this->convertValue($typeItem->getType(), $valueItem);

                $caseCode = $this->getValueCode($valueItem);
                $codeText = $caseCode->toString();

                if ($lastCode !== $codeText) {
                    $case = $choiceCode->addCase($value);

                    $case->appendContents($caseCode);

                    $lastCase = $case;
                    $lastCode = $codeText;
                } else {
                    $lastCase->addLabel($value);
                }

            }

            $choiceCode->at("default")->addText($defaultCode);
        } else {
            $valueItem = reset($values_l);
            $valueCode = $this->getValueCode($valueItem);

            if ($pendingValue ||
                // $typeItem->getType() == TokenTypeItem::TOKENID ||
                $this->choiceLevel > 0 ||
                !is_null($valueItem->getNext())) {

                $this->onlyFirstLevel = true;
                $ifCondition = $this->getValueItemCondition($typeItem, $valueItem, $this->choiceLevel);
                $this->onlyFirstLevel = false;

                $choiceCode = $rootCode->addIf($ifCondition, true);

                $choiceCode->appendContents($valueCode);

                $choiceCode->at("else")->addText($defaultCode);
            } else {
                $rootCode->appendContents($valueCode);
            }
        }

        return $code;
    }

    protected function getChoiceMultipleTypeItem(SyntaxItem $syntaxItem)
    {
        // Evaluate the special conditions
        $tokenIdentDeferred = false;

        $tokenItem = $syntaxItem->findType(TokenTypeItem::TOKENID);
        if (!is_null($tokenItem) && $syntaxItem->hasType(TokenTypeItem::KEYWORD)) {
            $valueIdent = $tokenItem->findValue("IDENT");
            if (!is_null($valueIdent)) {
                $this->pendingValue = $valueIdent;
                $tokenIdentDeferred = true;
            }
        }

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        if ($this->choiceLevel == 0) {
            $switchCondition = "\$stream->current()->type";
        } else {
            $switchCondition = "\$stream->look({$this->choiceLevel})->type";
        }

        $switchCode = $code->addSwitch($switchCondition);

        // Process multiple types in the proper order
        $tokenItem = $syntaxItem->findType(TokenTypeItem::TOKENID);
        if (!is_null($tokenItem)) {
            $tokenValues = $tokenItem->getValueItems();
            if (count($tokenValues) > 1 || !$tokenIdentDeferred) {

                $lastCode = "";
                $lastCase = null;
                foreach ($tokenValues as $valueItem) {
                    if ($tokenIdentDeferred && $valueItem->getValue() == "IDENT")
                        continue;

                    $value = $this->convertValue(TokenTypeItem::TOKENID, $valueItem);

                    $this->typeChecked = true;
                    $caseCode = $this->getValueCode($valueItem);
                    $codeText = $caseCode->toString();

                    if ($lastCode !== $codeText) {
                        $case = $switchCode->addCase($value);

                        $case->appendContents($caseCode);

                        $lastCase = $case;
                        $lastCode = $codeText;
                    } else {
                        $lastCase->addLabel($value);
                    }

                }
            }
        }

        $lastCode = "";
        $lastCase = null;
        foreach ($syntaxItem->getTypeItems() as $typeItem) {
            if ($typeItem->getType() == TokenTypeItem::TOKENID)
                continue;

            $value = $this->convertType($typeItem);

            $this->typeChecked = true;
            $caseCode = $this->getChoiceSingleTypeItem($typeItem);
            $codeText = $caseCode->toString();

            if ($lastCode !== $codeText) {
                $case = $switchCode->addCase($value);

                $case->appendContents($caseCode);

                $lastCase = $case;
                $lastCode = $codeText;
            } else {
                $lastCase->addLabel($value);
            }

        }

        $this->typeChecked = false;

        $expected = $syntaxItem->toString();
        $defaultCode = "\$stream->unexpectedToken(\$stream->look({$this->choiceLevel}), \"{$expected}\");";
        $switchCode->at("default")->addText($defaultCode);

        return $code;
    }

    /**
     * @param TokenValueItem $valueItem
     * @return TextBlock
     */
    protected function getValueCode(TokenValueItem $valueItem): TextBlock
    {
        $next = $valueItem->getNext();
        if (!is_null($next)) {
            $this->choiceLevel++;
            $caseCode = $this->getChoiceCode($next);
            $this->choiceLevel--;
        } else {
            $nodeId = array_key_first($valueItem->getNodeIds());
            $node = $this->dom->getElementById($nodeId);
            $caseCode = $this->processNode($node);
        }

        return $caseCode;
    }

    private function getSwitchCondition(TokenTypeItem $typeItem): string
    {
        if ($this->choiceLevel == 0) {
            $test = "\$stream->current()";
        } else {
            $test = "\$stream->look({$this->choiceLevel})";
        }

        if ($typeItem->getType() == TokenTypeItem::TOKENID) {
            $test .= "->type";
        } else {
            $test .= "->value";
        }

        return $test;
    }

    private function getTypeCondition(TokenTypeItem $typeItem): string
    {
        if ($this->choiceLevel == 0) {
            $test = "\$stream->current()->type";
        } else {
            $test = "\$stream->look({$this->choiceLevel})->type";
        }

        $test .= " == " . $this->convertType($typeItem);

        return $test;
    }

}