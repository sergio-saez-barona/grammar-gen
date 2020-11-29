<?php


namespace IGrammar\Lang\php;

use IGrammar\Lang\CodeBuilder;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\Buffer;
use ItiCps\Code\Facades\Code;
use DOMDocument;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Contracts\Config;
use ItiCps\Support\Facades\Log;

class PhpBuilder extends CodeBuilder
{
    private $outputDir = "";
    private $namespace = null;

    /**
     * PhpBuilder constructor.
     * @param string $outputDir
     */
    public function __construct(string $outputDir)
    {
        $this->outputDir = $outputDir;
    }

    public function run(DOMDocument $dom, Config $config)
    {
        if ($config->isset("ns")) {
            $this->namespace = $config->get("ns");
        }

        $debug = $config->get("debug");

        Code::setCurrentLanguage("php");
        Buffer::setTabSize(4);

        $lexer = new LexerGrammar($dom);
        $lexer->process();

        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $parser = new ParserCode($dom, $parserGrammar, $debug);
        $parser->process();

        $root = CodeFactory::create("directory", $this->outputDir);

        $scannerFile = $root->addFile("Scanner");
        $parserFile = $root->addFile("Parser");
        $keywordsFile = $root->addFile("Keywords");

        if (!is_null($this->namespace)) {
            $scannerFile->addText("namespace {$this->namespace};");
            $scannerFile->addNewLine();
            $parserFile->addText("namespace {$this->namespace};");
            $parserFile->addNewLine();
            $keywordsFile->addText("namespace {$this->namespace};");
            $keywordsFile->addNewLine();
        }

        if ($debug) {
            $parserFile->addText("use ItiCps\Support\Facades\Log;");
            $parserFile->addNewLine();
        }

        $scannerCode = $scannerFile->addClass("Scanner");
        $parserCode = $parserFile->addClass("Parser");
        $keywordsCode = $keywordsFile->addClass("Keywords");

        // Scanner
        $scannerCode->setSuperclass("BaseScanner");
        $this->addScannerMainCode($scannerCode);
        $lexer->addSymbols($scannerCode);
        $lexer->addKeywords($keywordsCode);

        // Parser
        $parserCode->setSuperclass("BaseParser");
        $this->addParserMainCode($parserCode, $dom->firstChild->firstChild->attributes["name"]->value);
        $parser->addMethods($parserCode->at("methods"));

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

        // Main method
        $method = $code->at("methods")->addMethod("parseMainRule");
        $method->setVisibility("public");

        $method->addText("\$stream = \$this->getStream();");
        $method->addEmptyLine();

        $method->addText('$this->parse' . $firstRule . '();');
        $method->addEmptyLine();

        $method->addText("\$stream->expect(Token::EOF);");
    }

}