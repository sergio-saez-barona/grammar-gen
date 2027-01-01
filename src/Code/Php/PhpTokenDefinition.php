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
use Ssaezba\GrammarGen\DOM\CheckGrammar;
use Ssaezba\GrammarGen\Grammar\BaseTokenDefinition;
use Ssaezba\AppSupport\Support\Facades\Log;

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
        $regex = PhpHelper::escapeSingleQuoted($regex);
        $modifier = "";
        if ($this->getModifier()) {
            $modifier = $this->getModifier();
        }

        if (CheckGrammar::checkPredefinedToken($name)) {
            $text->addCommentLine("Redefining the '$name' token");
            $text->addText("\$this->getToken(Token::{$name})->setRegex('/{$regex}/{$modifier}');");
        } else {
            $this->warnIfOverlapsIdent($regex, $modifier);
            $label = str_replace("_", "-", $name);
            $text->addText("Token::addName(Token::{$name}, \"$label\");");
            $text->addText("\$this->addToken(Token::{$name}, '/{$regex}/{$modifier}');");
        }
        $text->addEmptyLine();
    }

    /**
     * IDENT is tried first (priority 10) and the user tokens afterwards (500), so a token that matches
     * identifiers is never recognized unless the scanner subclass changes its priority.
     * The check tries some typical identifiers: it is a hint, not a proof.
     */
    private function warnIfOverlapsIdent(string $regex, string $modifier): void
    {
        $samples = ["A", "a", "Ab", "aB", "_a", "A_b", "A1", "a1", "Abc_Def", "ab_cd"];
        $matching = [];
        foreach ($samples as $sample) {
            // The scanner matches from the beginning of the text, the regex is already anchored with ^
            if (@preg_match("/{$regex}/{$modifier}", $sample, $matches) === 1 && $matches[0] === $sample) {
                $matching[] = $sample;
            }
        }
        if ($matching) {
            $name = $this->getName();
            Log::warning("Token '{$name}' also matches identifiers (" . implode(", ", array_slice($matching, 0, 3)) .
                "...): IDENT is tried first, so '{$name}' is never recognized unless the scanner subclass gives it " .
                "a lower priority number, e.g. \$this->getToken(Token::{$name})->setPriority(5) in init()");
        }
    }
}
