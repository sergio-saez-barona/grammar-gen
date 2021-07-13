<?php


namespace IGrammar\Lang\php;

use IGrammar\Grammar\CheckToken;
use IGrammar\Grammar\SyntaxItem;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Support\Facades\Log;

trait ParserChoiceCode
{
    protected $choiceLevel = 0;
    protected $choiceTested = false;
    protected $choiceStack = [];

    /**
     * @param SyntaxItem $childList
     * @return mixed
     */
    protected function codeChoiceList(SyntaxItem $childList): TextBlock
    {
        if ($childList->hasMultipleChildren()) {
            $code = $this->codeChoiceMultipleToken($childList);
        } else {
            /** @var CheckToken $token */
            $token = $childList->getTokens()[0];

            $code = $this->codeChoiceSingleToken($token);
        }

        if ($this->choiceLevel == 0) {
            $code->addEmptyLine();
        }

        return $code;
    }

    protected function codeChoiceMultipleToken(SyntaxItem $childList)
    {
        $this->pushChoice(ChoiceType::MULTIPLE_TOKEN);

        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $consumeTerminal = false;
        $switchCondition = "\$stream->current()->type";

        $tokenType = "TOKEN";

        $switchCode = $code->addSwitch($switchCondition);
        foreach ($childList->getTokens() as $token) {
            $element = $token->getToken();
            $value = $this->convertValue($tokenType, $element);

            $case = $switchCode->addCase($value);

            $childCode = $this->codeChoiceSingleToken($token);
            $case->appendContents($childCode);
        }

        $defaultExpression = $this->getListCondition($childList, 0, true, $consumeTerminal);
        $switchCode->at("default")->addText("{$defaultExpression};");

        $this->popChoice();

        return $code;
    }

    protected function codeChoiceSingleToken(CheckToken $token)
    {
        if ($token->isTerminal()) {
            if ($token->hasValueAny()) {
                $code = $this->codeChoiceTerminalTokenWithAny($token);
            } else {
                $code = $this->codeChoiceTerminalToken($token);
            }
        } else {
            if ($token->hasValueAny()) {
                $code = $this->codeChoiceSingleTokenWithAny($token);
            } else {
                Log::critical("A non-terminal token without any value");
            }
        }

        return $code;
    }

    /**
     * @param CheckToken $token
     * @return mixed
     */
    protected function codeChoiceTerminalToken(CheckToken $token)
    {
        if ($token->hasMultipleValues()) {
            $this->pushChoice(ChoiceType::MULTIPLE_VALUE_TERMINAL);
        } else {
            $this->pushChoice(ChoiceType::SINGLE_VALUE_TERMINAL);
        }

        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $consumeTerminal = $token->isTerminal() && ($this->choiceLevel == 0);
        $convert = true;
        $tokenType = $token->getToken();

        $values = [];
        $childNodes = [];
        foreach ($token->getValues() as $value) {
            $element = $value->getValue();
            $values[] = $element;
            $referenceNode = $value->getReferenceNode();
            if ($this->isFirstTerminalRequired($referenceNode)) {
                $consumeTerminal = false;
            }
            $childNodes[] = $referenceNode;
        }

        $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, false, $consumeTerminal, "expect");

        switch (count($childNodes)) {
            case 0:
                break;
            case 1:
                if ($consumeTerminal) {
                    $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, true, true, "expect");
                    $code->appendText($conditionExpression . ";");
                    $parentCode = $code;
                } else {
                    $parentCode = $code->addIf($conditionExpression);
                }

                $childCode = $this->processNode($childNodes[0], $consumeTerminal);
                $parentCode->appendContents($childCode);
                break;
            default:
                if ($consumeTerminal) {
                    if ($this->choiceTested) {
                        if ($this->choiceLevel == 0) {
                            $forward = "next()";
                        } else {
                            $forward = "look($this->choiceLevel)";
                            $consumeTerminal = false;
                        }
                        $conditionExpression = "\$stream->{$forward}->value";
                        $this->choiceTested = false;

                    } else {
                        $conditionExpression .= "->value";
                    }
                    $parentCode = $code->addSwitch($conditionExpression);
                } else {
                    if ($this->choiceTested) {
                        $this->choiceTested = false;

                        $forward = ($this->choiceLevel == 0) ? "current()" : "look($this->choiceLevel)";
                        $conditionExpression = "\$stream->{$forward}->value";
                        $parentCode = $code->addSwitch($conditionExpression);
                    } else {
                        if ($this->choiceLevel > 0) {
                            $ifCode = $code->addIf($conditionExpression, true);
                            $elseExpression = "";
                            for ($i = 0; $i < $this->choiceLevel; $i++) {
                                $elseExpression .= "\$stream->next();\n";
                            }
                            $elseExpression .= $this->getSingleTokenCondition($token, 0, true, false);
                            $ifCode->at("else")->addText("{$elseExpression};");

                            $conditionExpression = "\$stream->look({$this->choiceLevel})->value";
                            $parentCode = $ifCode->addSwitch($conditionExpression);
                        } else {
                            if ($this->prevChoice() != ChoiceType::MULTIPLE_TOKEN) {
                                $ifCode = $code->addIf($conditionExpression, true);
                                $elseExpression = $this->getSingleTokenCondition($token, 0, true, false);
                                $ifCode->at("else")->addText("{$elseExpression};");

                                $conditionExpression = "\$stream->current()->value";
                                $parentCode = $ifCode->addSwitch($conditionExpression);
                            } else {
                                $conditionExpression = "\$stream->current()->value";
                                $parentCode = $code->addSwitch($conditionExpression);

                                $defaultExpression = $this->getSingleTokenCondition($token, 0, true, false);
                                $parentCode->at("default")->addText("{$defaultExpression};");
                            }
                        }
                    }

                }

                $i = 0;
                foreach ($childNodes as $childNode) {
                    $value = $values[$i];
                    if ($convert) {
                        $value = $this->convertValue($tokenType, $value);
                    }
                    $i++;

                    $case = $parentCode->addCase($value);

                    $childCode = $this->processNode($childNode, $consumeTerminal);
                    $case->appendContents($childCode);
                }
        }

        $this->popChoice();

        return $code;
    }

    /**
     * @param CheckToken $token
     * @return mixed
     */
    protected function codeChoiceTerminalTokenWithAny(CheckToken $token)
    {
        $this->pushChoice(ChoiceType::MULTIPLE_VALUE_ANY);

        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $consumeTerminal = $token->isTerminal();
        $convert = true;
        $tokenType = $token->getToken();

        $values = [];
        $childNodes = [];
        $valueList = $token->getValues();
        $anyValue = array_shift($valueList);
        foreach ($valueList as $value) {
            $element = $value->getValue();
            $values[] = $element;
            $referenceNode = $value->getReferenceNode();
            if ($this->isFirstTerminalRequired($referenceNode)) {
                $consumeTerminal = false;
            }
            $childNodes[] = $referenceNode;
        }

        $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, false, $consumeTerminal, "expect");

        switch (count($childNodes)) {
            case 0:
                break;
            case 1:
                $parentCode = $code->addIf($conditionExpression, true);

                $childCode = $this->processNode($childNodes[0], $consumeTerminal);
                $parentCode->appendContents($childCode);

                $childCode = $this->processNode($anyValue->getReferenceNode(), $consumeTerminal);
                $parentCode->at("else")->appendContents($childCode);
                break;
            default:
                $conditionExpression .= "->value";
                $parentCode = $code->addSwitch($conditionExpression);

                $childCode = $this->processNode($anyValue->getReferenceNode(), $consumeTerminal);
                $parentCode->at("default")->appendContents($childCode);

                $i = 0;
                foreach ($childNodes as $childNode) {
                    $value = $values[$i];
                    if ($convert) {
                        $value = $this->convertValue($tokenType, $value);
                    }
                    $i++;

                    $case = $parentCode->addCase($value);

                    $childCode = $this->processNode($childNode, $consumeTerminal);
                    $case->appendContents($childCode);
                }
        }

        $this->popChoice();

        return $code;
    }

    /**
     * @param CheckToken $token
     * @return mixed
     */
    protected function codeChoiceSingleTokenWithAny(CheckToken $token)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        if ($this->topChoice() != ChoiceType::MULTIPLE_TOKEN) {
            $this->pushChoice(ChoiceType::SINGLE_VALUE_ANY);

            $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, false, false);

            $parentCode = $code->addIf($conditionExpression, true);

            $this->choiceLevel++;
            $nextList = $token->getValues()[0]->getChildren();
            $childCode = $this->codeChoiceList($nextList);
            $this->choiceLevel--;

            $parentCode->appendContents($childCode);

            $elseExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, true, false);
            $parentCode->at("else")->addText("{$elseExpression};");

            $this->popChoice();

        } else {
            $this->choiceLevel++;
            $nextList = $token->getValues()[0]->getChildren();
            $childCode = $this->codeChoiceList($nextList);
            $this->choiceLevel--;

            $code->appendContents($childCode);
        }

        return $code;
    }

    private function pushChoice(int $choiceType)
    {
        $this->choiceStack[] = $choiceType;
    }

    private function popChoice()
    {
        array_pop($this->choiceStack);
    }

    private function topChoice(): ?int
    {
        if (empty($this->choiceStack)) {
            return null;
        }

        return end($this->choiceStack);

    }

    private function prevChoice(): ?int
    {
        if (count($this->choiceStack) <= 1) {
            return null;
        }

        end($this->choiceStack);
        return prev($this->choiceStack);

    }

}