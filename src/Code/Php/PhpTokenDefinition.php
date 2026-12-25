<?php

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\GrammarGen\DOM\CheckGrammar;
use Ssaezba\GrammarGen\Grammar\BaseTokenDefinition;

class PhpTokenDefinition extends BaseTokenDefinition
{

    function __construct()
    {
        parent::__construct();
    }

    public function addConstant(TextBlock $text, int $index): void
    {
        $value = "self::USERDEF + {$index}";
        $text->addConst($this->getName(), $value, true);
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
