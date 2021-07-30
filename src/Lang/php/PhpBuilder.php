<?php


namespace IGrammar\Lang\php;

use IGrammar\Lang\CodeBuilder;
use IGrammar\Lang\ebnf\ParserGrammar;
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

        Config::set("code.options.model-factory", $config->get("model-factory"));
        Config::set("code.options.max-k", $config->get("max-k"));
        Config::set("code.options.scanner-code", $config->get("scanner-code"));
        Config::set("code.options.parser-code", $config->get("parser-code"));

        if ($config->get("model-factory") && !$config->get("parser-code")) {
            Log::critical("The 'model-factory' option requires the 'parser-code' option to be enabled.");
        }

        Code::setCurrentLanguage("php");
        Buffer::setTabSize(4);

        $scannerCode = new ScannerCode($dom);
        $scannerCode->process();

        // This regenerates the EBNF grammar in text format
        // Used for commentaries
        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $parserCode = new ParserCode($dom, $parserGrammar);
        $parserCode->process();

        $rootDirectory = CodeFactory::create("directory", $this->outputDir);

        // Scanner
        $scannerFile = $rootDirectory->addFile("Scanner", $namespace);
        $scannerText = $scannerFile->addClass("Scanner");
        $scannerText->setSuperclass("\\ItiCps\\Input\\Parser\\ScannerBase");
        $this->addScannerMainCode($scannerText);
        $scannerCode->addSymbols($scannerText);
        $scannerCode->addExternalTokens($scannerText);

        // Tokens
        $tokenFile = $rootDirectory->addFile("Token", $namespace);
        $tokenText = $tokenFile->addClass("Token");
        $tokenText->setSuperclass("\\ItiCps\\Input\\Parser\\TokenBase");
        $scannerCode->addTokens($tokenText);

        // Keywords
        $keywordsFile = $rootDirectory->addFile("Keywords", $namespace);
        $keywordsText = $keywordsFile->addClass("Keywords");
        $scannerCode->addKeywords($keywordsText);

        // Objects
        if ($config->get("model-factory")) {
            $objectsFile = $rootDirectory->addFile("Objects", $namespace);
            $objectsText = $objectsFile->addClass("Objects");
            $parserCode->addObjects($objectsText);
        }

        // Parser
        $parserFile = $rootDirectory->addFile("Parser", $namespace);
        $imports= $parserFile->addTextBlock()->as("imports");
        $imports->addText("use ItiCps\\Input\\Parser\\ScannerBase;");
        $imports->addEmptyLine();

        $parserText = $parserFile->addClass("Parser");
        $parserText->setSuperclass("\\ItiCps\\Input\\Parser\\ParserBase");

        $this->addParserMainCode($parserText, $dom->firstChild->firstChild->getAttribute("name"));

        $parserCode->addMethods($parserText->at("methods"));

        if (!$config->get("model-factory", false)) {
            // If we are not going to use an external factory for the model objects,
            //  we need to import the actual classes.
            $parserCode->addImports($parserFile->at("imports"), $modelNs);
        }

        // Rules
        $rulesFile = $rootDirectory->addFile("Rules", $namespace);
        $rulesText = $rulesFile->addClass("Rules");
        $parserCode->addRules($rulesText);

        // Write down everything
        $rootDirectory->dump();
    }

    public function addScannerMainCode(TextBlock $code)
    {
        if (Config::get("code.options.scanner-code")) {
            $traits = $code->at("prolog");
            $traits->addText("use ScannerCode;");
        }

        /** @var PhpMethod $method */
        $method = $code->addMethod("__construct");
        $method->setVisibility("public");
        $method->addText('parent::__construct($this->symbols);');
    }

    public function addParserMainCode(TextBlock $code, $firstRule)
    {
        if (Config::get("code.options.parser-code")) {
            $traits = $code->at("prolog");
            $traits->addText("use ParserCode;");
        }

        $firstRule = rule_to_string($firstRule);

        // Main method
        $method = $code->at("methods")->addMethod("parseMainRule");
        $method->setVisibility("public");

        $method->addText("\$stream = \$this->getStream();");
        $method->addEmptyLine();

        $method->addText('$this->parse' . $firstRule . '();');
        $method->addEmptyLine();

        $method->addText("\$stream->expect(Token::EOF);");

        // GetScanner
        /** @var PhpMethod $method */
        $method = $code->at("methods")->addMethod("getScanner");
        $method->setVisibility("protected");
        $method->setReturn("ScannerBase");

        $ifCode = $method->addIf("!isset(\$this->scanner)");
        $ifCode->addText("\$this->scanner = new Scanner();");
        $method->addEmptyLine();

        $method->addText("return \$this->scanner;");
    }

}