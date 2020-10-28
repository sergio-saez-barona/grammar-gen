<?php


namespace IGrammar\Lang\php;

use IGrammar\Lang\CodeBuilder;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\Code;
use DOMDocument;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMethod;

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

        $this->addMainCode($parserCode);

        $parser->addMethods($parserCode->at("methods"));

        $this->addHelperMethods($parserCode->at("methods"));

        $root->dump();
    }

    public function addMainCode(TextBlock $place)
    {
        // MAin attributes
        $members = $place->at("members");
        $members->addMember("filename", "private");
        $members->addCommentLine('* @var Stream $stream');
        $members->addMember("stream", "private");
        $members->addMember("model", "private");

        // Main method
        $method = $place->at("methods")->addMethod("parseFile");
        $method->setVisibility("public");
        $method->addParameter("filename", "string");

        $method->addText('$this->model = null;');
        $method->addText('$this->filename = basename($filename);');
        $method->addNewLine();
        $method->addText('$scanner = new Scanner();');
        $method->addText('$this->stream = $scanner->scanFile($filename);');
        $method->addNewLine();
        $method->addText('$this->parse();');
        $method->addNewLine();
        $method->addText('return $this->model;');
    }

    public function addHelperMethods(TextBlock $place)
    {
        $place->addCommentLineSep("Helper methods");

        /** @var PhpMethod $method */
        $method = $place->addMethod("getLocation");
        $method->setVisibility("private");
        $method->addParameter("token", "Token");
        $method->setReturn("string");
        $method->addText('return "{$this->filename}:{$token->line}:{$token->column}"');

    }
}