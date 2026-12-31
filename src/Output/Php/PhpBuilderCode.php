<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Output\Php;

// require_once "code-helpers.php";

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Facades\Buffer;
use Ssaezba\PhpFastCode\Facades\Code;
use Ssaezba\PhpFastCode\Facades\CodeFactory;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\GrammarGen\DOM\EBNFGrammar;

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

    public function run(BaseGrammar $grammar, \DOMDocument $dom, \Ssaezba\AppSupport\Contracts\Config $config): void
    {
        $namespace = $config->get("ns");
        $modelNs = (string)$config->get("model");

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
        $parserGrammar = new EBNFGrammar($dom);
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

        // Objects
        if ($config->get("model-factory")) {
            $factoryCode = new PhpFactoryCode($grammar);
            $factoryCode->generate($rootDirectory, $namespace, $modelNs);
        }

        // Parser
        // Write down everything
        $rootDirectory->dump();

    }

}