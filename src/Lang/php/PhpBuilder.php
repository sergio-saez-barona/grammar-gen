<?php


namespace IGrammar\Lang\php;

use IGrammar\Lang\CodeBuilder;
use ItiCps\Code\Facades\Code;
use DOMDocument;

class PhpBuilder extends CodeBuilder
{
    private $outputDir = "";

    /**
     * PhpBuilder constructor.
     * @param string $outputDir
     */
    public function __construct(string $outputDir)
    {
        $this->outputDir = $outputDir;
    }

    public function run(DOMDocument $dom) {

        Code::setCurrentLanguage("php");

        $lexer = new LexerGrammar($dom);
        $lexer->process();

        $parser = new ParserGrammar($dom);
        $parser->process();

        $text = "";

        /* LEXER info */
        $text .= $lexer->getLexer();

        /* PARSER info */
        $text .= $parser->getParser();

        echo $text;
    }
}