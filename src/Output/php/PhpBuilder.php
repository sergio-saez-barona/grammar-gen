<?php


namespace ItiCps\IGrammar\Output\php;

use ItiCps\IGrammar\Output\CodeBuilder;
use ItiCps\IGrammar\Output\ebnf\ParserGrammar;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\Buffer;
use ItiCps\Code\Facades\Code;
use DOMDocument;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;
use ItiCps\IGrammar\Syntax\SyntaxTable;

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

        $scannerCode = new PhpScannerCode($dom);
        $scannerCode->process();

        // This regenerates the EBNF grammar in text format
        // Used for commentaries
        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $parserCode = new PhpParserCode($dom, $parserGrammar);
        $parserCode->process();

        $rootDirectory = CodeFactory::create("directory", $this->outputDir);

        // Scanner
        $scannerFile = $rootDirectory->addFile("Scanner", $namespace);
        /** @var PhpClass $scannerText */
        $scannerText = $scannerFile->addClass("Scanner");
        $scannerText->setSuperclass("\\ItiCps\\Input\\Parser\\ScannerBase");
        $scannerText->setAbstract(true);

        $this->addScannerMainCode($scannerText);
        $scannerCode->addSymbols($scannerText);
        $scannerCode->addExternalTokens($scannerText);

        // Tokens
        $tokenFile = $rootDirectory->addFile("Token", $namespace);
        /** @var PhpClass $tokenText */
        $tokenText = $tokenFile->addClass("Token");
        $tokenText->setSuperclass("\\ItiCps\\Input\\Parser\\TokenBase");
        $scannerCode->addTokens($tokenText);

        // Keywords
        $keywordsFile = $rootDirectory->addFile("Keywords", $namespace);
        /** @var PhpClass $keywordsText */
        $keywordsText = $keywordsFile->addClass("Keywords");
        $scannerCode->addKeywords($keywordsText);

        // Objects
        if ($config->get("model-factory")) {
            // Objects file
            $objectsFile = $rootDirectory->addFile("Objects", $namespace);
            /** @var PhpClass $objectsText */
            $objectsText = $objectsFile->addClass("Objects");
            $parserCode->addObjects($objectsText);

            // Model Factory
            $factoryFile = $rootDirectory->addFile("ModelFactory", $namespace);
            /** @var PhpClass $objectsText */
            $factoryText = $factoryFile->addClass("ModelFactory");
            $factoryText->setSuperclass("\\ItiCps\\Input\\Parser\\ModelFactoryBase");
            $parserCode->addClasses($modelNs, $factoryText);
            $this->addFactoryMainCode($factoryText);
        }

        // Parser
        $parserFile = $rootDirectory->addFile("Parser", $namespace);
        $imports = $parserFile->addTextBlock()->as("imports");

        /** @var PhpClass $parserText */
        $parserText = $parserFile->addClass("Parser");
        $parserText->setSuperclass("\\ItiCps\\Input\\Parser\\ParserBase");
        $parserText->setAbstract(true);

        $this->addParserMainCode($parserText, $dom->firstChild->firstChild->getAttribute("name"));

        $parserCode->addMembers($parserText->at("members"));
        $parserCode->addMethods($parserText->at("methods"));

        // If we are going to use an external factory for the model objects,
        //  we need to import the base classes anyway.
        $parserCode->addImports($imports, $modelNs);

        // Rules
        $rulesFile = $rootDirectory->addFile("Rules", $namespace);
        $rulesText = $rulesFile->addClass("Rules");
        $parserCode->addRules($rulesText);

        // Write down everything
        $rootDirectory->dump();
    }

    public function addScannerMainCode(TextBlock $code)
    {
        /** @var PhpMethod $method */
        $method = $code->addMethod("__construct");
        $method->setVisibility("public");
        $method->addText('parent::__construct($this->symbols);');
    }

    public function addFactoryMainCode(TextBlock $code)
    {
        /** @var PhpMethod $method */
        $method = $code->addMethod("__construct");
        $method->setVisibility("public");
        $method->addParameter("classes", "array");
        $method->addText('parent::__construct(array_merge($this->classes, $classes));');
    }

    public function addParserMainCode(TextBlock $code, $firstRule)
    {
        // Methods to be implemented
        $prolog = $code->at("prolog");
        if (Config::get("code.options.parser-code")) {
            $prolog->addText("abstract protected function beginRule(string \$rule, ?object \$object, string \$typeName, bool \$isNew);");
            $prolog->addText("abstract protected function endRule(string \$rule, ?object \$object, string \$typeName, bool \$isNew);");
        }

        if (Config::get("code.options.model-factory")) {
            $prolog->addText("abstract protected function createObject(string \$classname) : object;");
        }

        $firstRule = rule_to_string($firstRule);

        // Main method
        $place = $code->at("methods");

        $place->addCommentLineSep("MAIN RULE", 40);
        $method = $place->addMethod("parseMainRule");
        $method->setVisibility("public");

        $method->addText("\$stream = \$this->getStream();");
        $method->addEmptyLine();

        $method->addText('$this->parse' . $firstRule . '();');
        $method->addEmptyLine();

        $method->addText("\$stream->expect(Token::EOF);");

    }

}