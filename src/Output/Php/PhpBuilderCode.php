<?php

namespace ItiCps\IGrammar\Output\Php;

// require_once "code-helpers.php";

use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\Buffer;
use ItiCps\Code\Facades\Code;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\Output\ebnf\ParserGrammar;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;

class PhpBuilderCode
{
    private string $outputDir = "";

    /**
     * PhpBuilder constructor.
     * @param string $outputDir
     */
    public function __construct(string $outputDir)
    {
        $this->outputDir = $outputDir;
    }

    public function run(BaseGrammar $grammar, \DOMDocument $dom, \ItiCps\Contracts\Config $config): void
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

        // This regenerates the EBNF grammar in text format
        // Used for commentaries
        $parserGrammar = new ParserGrammar($dom);
        $parserGrammar->process();

        $rootDirectory = CodeFactory::create("directory", $this->outputDir);

        $tokenCode = new PhpTokenCode($grammar);
        $tokenCode->generate($rootDirectory, $namespace);

        $keywordsCode = new PhpKeywordsCode($grammar);
        $keywordsCode->generate($rootDirectory, $namespace);

        $rulesCode = new PhpRulesCode($grammar);
        $rulesCode->generate($rootDirectory, $namespace);

        $scannerCode = new PhpScannerCode($grammar);
        $scannerCode->generate($rootDirectory, $namespace);

        $parserCode = new PhpParserCode($grammar, $parserGrammar);
        $parserCode->generate($rootDirectory, $namespace, $modelNs);

        // Write down everything
        $rootDirectory->dump();

        return;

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

    }

    public function addFactoryMainCode(TextBlock $code)
    {
        /** @var PhpMethod $method */
        $method = $code->addMethod("__construct");
        $method->setVisibility("public");
        $method->addParameter("classes", "array");
        $method->addText('parent::__construct(array_merge($this->classes, $classes));');
    }


}