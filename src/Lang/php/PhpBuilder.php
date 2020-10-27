<?php


namespace IGrammar\Lang\php;

use IGrammar\Lang\CodeBuilder;
use ItiCps\Code\Facades\Code;
use DOMDocument;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpClass;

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

    public function run(DOMDocument $dom)
    {
        Code::setCurrentLanguage("php");

        $lexer = new LexerGrammar($dom);
        $lexer->process();

        $parser = new ParserGrammar($dom);
        $parser->process();

        $root = CodeFactory::create("directory", $this->outputDir);

        /** @var PhpClass $scannerCode */
        $scannerCode = $root->addFile("Scanner")->addClass("Scanner");
        $parserCode = $root->addFile("Parser")->addClass("Parser");
        $keywordsCode = $root->addFile("Keywords")->addClass("Keywords");

        $scannerCode->setSuperclass("BaseScanner");
        $lexer->addSymbols($scannerCode);
        $lexer->addKeywords($keywordsCode);

        $parser->addMethods($parserCode->at("methods.public"));

        $root->dump();
    }
}