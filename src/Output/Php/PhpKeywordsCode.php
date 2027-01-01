<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Output\Php;

use Ssaezba\PhpFastCode\Core\Directory;
use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMember;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\GrammarGen\Code\Php\PhpKeyword;
use Ssaezba\GrammarGen\DOM\CheckGrammar;
use Ssaezba\GrammarGen\Code\Php\PhpGrammar;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;
use Ssaezba\GrammarGen\Model\TokenDefinition;
use Ssaezba\AppSupport\Support\Facades\Log;

/**
 * It generates the lexer files
 */
class PhpKeywordsCode extends PhpClassCode
{
    public function __construct(BaseGrammar $grammar)
    {
        parent::__construct($grammar, "Keywords");
    }

    public function generate(Directory $directory, string $namespace): void
    {
        parent::init($directory, $namespace, false);
        $this->addKeywords();
    }

    private static function escape($str): string
    {
        return addcslashes($str, "'\\");
    }

    private function addKeywords(): void
    {
        $keywords_l = $this->grammar->getKeywords();
        // Sorted by location (asort compared the objects; ECore objects start with a random eId)
        self::sortByLocation($keywords_l);

        $code = $this->body->at("constants");

        foreach ($keywords_l as $keyword) {
            $keyword->addConstant($code);
        }

        // $text = "\n/*\n" . implode("\n", $keywords) . "\n*/\n";
        // $this->body->addText($text);
    }

}
