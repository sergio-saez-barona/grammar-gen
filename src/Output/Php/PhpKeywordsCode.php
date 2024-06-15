<?php

namespace ItiCps\IGrammar\Output\Php;

use ItiCps\Code\Core\Directory;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMember;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\IGrammar\Code\Php\PhpKeyword;
use ItiCps\IGrammar\DOM\CheckGrammar;
use ItiCps\IGrammar\Code\Php\PhpGrammar;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\Model\TokenDefinition;
use ItiCps\Support\Facades\Log;

/**
 * It generates the lexer files
 */
class PhpKeywordsCode extends PhpBaseClass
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
        $keywords_l = array_keys($this->grammar->getKeywords());
        sort($keywords_l);

        $text = $this->body->at("constants");

        foreach ($keywords_l as $key) {
            /** @var PhpKeyword $keyword */
            $keyword = $this->grammar->findInKeywords($key);
            $keyword->addConstant($text);
        }

        // $text = "\n/*\n" . implode("\n", $keywords) . "\n*/\n";
        // $this->body->addText($text);
    }

}
