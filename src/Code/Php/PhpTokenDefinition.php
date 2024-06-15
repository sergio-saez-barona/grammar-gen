<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\DOM\CheckGrammar;
use ItiCps\IGrammar\Grammar\BaseTokenDefinition;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;

class PhpTokenDefinition extends BaseTokenDefinition implements PhpCodeInterface
{

    function __construct()
    {
        parent::__construct();
    }

    public function addConstant(TextBlock $text, int $index)
    {
        $value = "self::USERDEF + {$index}";
        $text->addConst("{$this->getName()}")->setValue("{$value}");
    }

    public function addDefinition(TextBlock $text): void
    {
        $name = $this->getName();
        $regex = $this->getValue();
        if ($regex[0] != "^") {
            $regex = "^$regex";
        }
        $modifier = "";
        if ($this->getModifier()) {
            $modifier = $this->getModifier();
        }

        if (CheckGrammar::checkPredefinedToken($name)) {
            $text->addCommentLine("Redefining the '$name' token");
            $text->addText("\$this->getToken(Token::{$name})->setRegex('/{$regex}/{$modifier}');");
        } else {
            $label = str_replace("_", "-", $name);
            $text->addText("Token::addName(Token::{$name}, \"$label\");");
            $text->addText("\$this->addToken(Token::{$name}, '/{$regex}/{$modifier}');");
        }
        $text->addEmptyLine();
    }
}
