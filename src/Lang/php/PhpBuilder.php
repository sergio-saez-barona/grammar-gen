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
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;
use IGrammar\Syntax\SyntaxTable;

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

    public function run(DOMDocument $dom, SyntaxTable $syntax, \ItiCps\Contracts\Config $config, array $catalog)
    {
        $namespace = $config->get("ns");
        $modelNs = $config->get("model");

        Config::set("code.options.model-factory", $config->get("model-factory", false));
        Config::set("code.options.rule-process", $config->get("rule-process", false));

        Code::setCurrentLanguage("php");
        Buffer::setTabSize(4);

        $lexer = new LexerGrammar($dom);
        $lexer->process();

        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $parser = new ParserCode($dom, $parserGrammar);
        $parser->process();

        $root = CodeFactory::create("directory", $this->outputDir);

        $scannerFile = $root->addFile("Scanner", $namespace);
        $parserFile = $root->addFile("Parser", $namespace);
        $keywordsFile = $root->addFile("Keywords", $namespace);
        $rulesFile = $root->addFile("Rules", $namespace);

        $parserFile->addTextBlock()->as("imports");

        $scannerCode = $scannerFile->addClass("Scanner");
        $parserCode = $parserFile->addClass("Parser");
        $keywordsCode = $keywordsFile->addClass("Keywords");
        $rulesCode = $rulesFile->addClass("Rules");

        // Scanner
        $scannerCode->setSuperclass("ScannerBase");
        $this->addScannerMainCode($scannerCode);
        $lexer->addSymbols($scannerCode);
        $lexer->addKeywords($keywordsCode);
        $parser->addRules($rulesCode);

        // Parser
        $parserCode->setSuperclass("ParserBase");
        $this->addParserMainCode($parserCode, $dom->firstChild->firstChild->attributes["name"]->value);
        $parser->addMethods($parserCode->at("methods"));

        if (!$config->get("model-factory", false)) {
            $parser->addImports($parserFile->at("imports"), $modelNs);
        }

        $root->dump();
    }

    public function addScannerMainCode(TextBlock $code)
    {
        $traits = $code->at("prolog");
        $traits->addText("use ScannerCode;");
        $traits->addEmptyLine();

        /** @var PhpMethod $method */
        $method = $code->addMethod("__construct");
        $method->setVisibility("public");
        $method->addText('parent::__construct($this->symbols);');
        $method->addNewLine();
        $method->addText('$this->init();');
    }

    public function addParserMainCode(TextBlock $code, $firstRule)
    {
        $traits = $code->at("prolog");
        $traits->addText("use ParserCode;");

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