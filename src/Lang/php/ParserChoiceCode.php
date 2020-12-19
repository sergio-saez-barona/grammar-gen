<?php


namespace IGrammar\Lang\php;

use IGrammar\Grammar\CheckToken;
use IGrammar\Grammar\CheckTree;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Support\Facades\Log;

trait ParserChoiceCode
{
    protected $choiceLevel = 0;

    /**
     * @param CheckTree $childList
     * @return mixed
     */
    protected function codeChoiceList(CheckTree $childList): TextBlock
    {
        if ($childList->hasMultipleChildren()) {
            $code = $this->codeChoiceMultipleToken($childList);
        } else {
            /** @var CheckToken $token */
            $token = $childList->getTokens()[0];

            $code = $this->codeChoiceSingleToken($token);
        }

        return $code;
    }

    protected function codeChoiceMultipleToken(CheckTree $childList)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $consumeTerminal = false;
        $switchCondition = $this->getListCondition($childList, $this->choiceLevel, false, $consumeTerminal);
        $switchCondition .= "->type";

        $tokenType = "TOKEN";

        $switchCode = $code->addSwitch($switchCondition);
        foreach ($childList->getTokens() as $token) {
            $element = $token->getToken();
            $value = $this->convertValue($tokenType, $element);

            $case = $switchCode->addCase($value);

            $childCode = $this->codeChoiceSingleToken($token);
            $case->appendContents($childCode);
        }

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
            if ($this->isFirstChildIdentifier($referenceNode)) {
                $consumeTerminal = false;
            }
            $childNodes[] = $referenceNode;
        }

        $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, false, $consumeTerminal, "expect");

        switch (count($childNodes)) {
            case 0:
                break;
            case 1:
                $parentCode = $code->addIf($conditionExpression);

                $childCode = $this->processNode($childNodes[0], $consumeTerminal);
                $parentCode->appendContents($childCode);
                break;
            default:
                $conditionExpression .= "->value";
                $parentCode = $code->addSwitch($conditionExpression);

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
        return $code;
    }

    /**
     * @param CheckToken $token
     * @return mixed
     */
    protected function codeChoiceTerminalTokenWithAny(CheckToken $token)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $consumeTerminal = $token->isTerminal();
        $convert = true;
        $tokenType = $token->getToken();

        $values = [];
        $childNodes = [];
        foreach ($token->getValues() as $value) {
            $element = $value->getValue();
            $values[] = $element;
            $referenceNode = $value->getReferenceNode();
            if ($this->isFirstChildIdentifier($referenceNode)) {
                $consumeTerminal = false;
            }
            $childNodes[] = $referenceNode;
        }

        $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, false, $consumeTerminal, "expect");

        switch (count($childNodes)) {
            case 0:
                break;
            case 1:
                $parentCode = $code->addIf($conditionExpression);

                $childCode = $this->processNode($childNodes[0], $consumeTerminal);
                $parentCode->appendContents($childCode);
                break;
            default:
                $conditionExpression .= "->value";
                $parentCode = $code->addSwitch($conditionExpression);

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

        $conditionExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, false, false);

        $parentCode = $code->addIf($conditionExpression, true);

        $this->choiceLevel++;
        $nextList = $token->getValues()[0]->getChildren();
        $childCode = $this->codeChoiceList($nextList);
        $this->choiceLevel--;

        $parentCode->appendContents($childCode);

        $elseExpression = $this->getSingleTokenCondition($token, $this->choiceLevel, true, false);
        $parentCode->at("else")->addText("{$elseExpression};");

        return $code;
    }

}