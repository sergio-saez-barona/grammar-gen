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
        $debug = $config->get("debug");
        $namespace = $config->get("ns");
        $modelNs = $config->get("model");

        Code::setCurrentLanguage("php");
        Buffer::setTabSize(4);

        $lexer = new LexerGrammar($dom);
        $lexer->process();

        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $parser = new ParserCode($dom, $parserGrammar, $debug);
        $parser->process();

        $root = CodeFactory::create("directory", $this->outputDir);

        $scannerFile = $root->addFile("Scanner", $namespace);
        $parserFile = $root->addFile("Parser", $namespace);
        $keywordsFile = $root->addFile("Keywords", $namespace);

        $parserFile->addTextBlock()->as("imports");
        if ($debug) {
            $parserFile->at("imports")->addText("use ItiCps\Support\Facades\Log;");
            $parserFile->at("imports")->addText("use Psr\Log\LogLevel;");
            $parserFile->at("imports")->addEmptyLine();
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
        $parser->addImports($parserFile->at("imports"), $modelNs);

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