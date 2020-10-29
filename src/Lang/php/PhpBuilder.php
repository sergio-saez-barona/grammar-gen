<?php


namespace IGrammar\Lang\php;

use IGrammar\Lang\CodeBuilder;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\Code;
use DOMDocument;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Support\Facades\Log;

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

        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $parser = new ParserCode($dom, $parserGrammar);
        $parser->process();

        $root = CodeFactory::create("directory", $this->outputDir);

        /** @var PhpClass $scannerCode */
        $scannerCode = $root->addFile("Scanner")->addClass("Scanner");
        $parserCode = $root->addFile("Parser")->addClass("Parser");
        $keywordsCode = $root->addFile("Keywords")->addClass("Keywords");

        // Scanner
        $scannerCode->setSuperclass("BaseScanner");
        $this->addScannerMainCode($scannerCode);
        $lexer->addSymbols($scannerCode);
        $lexer->addKeywords($keywordsCode);

        // Parser
        $this->addParserMainCode($parserCode, $dom->firstChild->firstChild->attributes["name"]->value);
        $parser->addMethods($parserCode->at("methods"));
        $this->addParserHelperMethods($parserCode->at("methods"));

        $root->dump();
    }

    public function addScannerMainCode(TextBlock $code)
    {
        /** @var PhpMethod $method */
        $method = $code->addMethod("__construct");
        $method->setVisibility("public");
        $method->addText('parent::__construct($this->symbols);');
        $method->addNewLine();
        $method->addCommentLine('Set the type of line and block comments. Defaults to ANSI C');
        $method->addCommentLine('$this->setLineComment("//");');
        $method->addCommentLine('$this->setBlockComment("/*", "*/");');
    }

    public function addParserMainCode(TextBlock $code, $firstRule)
    {
        $firstRule = rule_to_string($firstRule);

        // MAin attributes
        $members = $code->at("members");
        $members->addMember("filename", "private");
        $members->addCommentLine('* @var Stream $stream');
        $members->addMember("stream", "private");
        $members->addMember("model", "private");

        // Main method
        $method = $code->at("methods")->addMethod("parseFile");
        $method->setVisibility("public");
        $method->addParameter("filename", "string");

        $method->addText('$this->model = null;');
        $method->addText('$this->filename = basename($filename);');
        $method->addNewLine();
        $method->addText('$scanner = new Scanner();');
        $method->addText('$this->stream = $scanner->scanFile($filename);');
        $method->addNewLine();
        $method->addText('$this->parse'.$firstRule.'();');
        $method->addNewLine();
        $method->addText('return $this->model;');
    }

    public function addParserHelperMethods(TextBlock $code)
    {
        $code->addCommentLineSep("Helper methods");

        /** @var PhpMethod $method */
        $method = $code->addMethod("getLocation");
        $method->setVisibility("private");
        $method->addParameter("token", "Token");
        $method->setReturn("string");
        $method->addText('return "{$this->filename}:{$token->line}:{$token->column}"');

    }
}