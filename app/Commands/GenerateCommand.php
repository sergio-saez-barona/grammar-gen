<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\App\Commands;

use Ssaezba\GrammarGen\App\Console;
use Ssaezba\AppSupport\Console\Flag;
use Ssaezba\AppSupport\Console\OutputDirectory;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Console\Value;
use Ssaezba\GrammarGen\Contracts\GrammarInterface;
use Ssaezba\GrammarGen\DOM\CheckGrammar;
use Ssaezba\GrammarGen\DOM\SyntaxGrammar;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;
use Ssaezba\GrammarGen\Output\Php\PhpBuilderCode;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\PhpFastCode\Core\CodeHeader;

class GenerateCommand extends GrammarCommand
{
    /** Name of the tool in the signature of the generated files */
    public const Tool = "cdt-grammar-gen";


    private array $langs = [];

    /**
     * Code constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->langs = load_config("lang");

        $this->setName("generate");
        $this->setDescription("Generates parser and scanner code in the selected high level language");
        $this->setUsage("generate [options]");

    }

    public function boot(): void
    {

        // Options
        $this->addGrammarOptions();

        $langOpt = new Value("lang", "L");
        $langOpt->setDescription("Language for the generated code")->setRequired(true);
        $langOpt->setValidValues(array_keys($this->langs));
        $langOpt->setLabel("lang");
        $this->options->addOption($langOpt);

        $nsOpt = new Value("ns");
        $nsOpt->setDescription("Parser namespace");
        $nsOpt->setRequired(true);
        $nsOpt->setLabel("namespace");
        $this->options->addOption($nsOpt);

        $modelOpt = new Value("model");
        $modelOpt->setDescription("Model namespace (required if the grammar has rules with a type)");
        $modelOpt->setLabel("namespace");
        $this->options->addOption($modelOpt);

        $factoryOpt = new Flag("model-factory");
        $factoryOpt->setDescription("Use a factory method to create model objects");
        $factoryOpt->setDefault(false);
        $this->options->addOption($factoryOpt);

        $scannerOpt = new Flag("scanner-code");
        $scannerOpt->setDescription("Includes code for extending the scanner behaviour");
        $scannerOpt->setDefault(true);
        $this->options->addOption($scannerOpt);

        $parserOpt = new Flag("parser-code");
        $parserOpt->setDescription("Includes code for extending the parser behaviour");
        $parserOpt->setDefault(true);
        $this->options->addOption($parserOpt);

        $maxKOpt = new Value("max-k", "k");
        $maxKOpt->setDescription("Maximum allowed lookahead value for a valid LL(k) grammar");
        $maxKOpt->setDefault(2);
        $maxKOpt->setLabel("number");
        $this->options->addOption($maxKOpt);

        $outputDir = new OutputDirectory("outputdir", "o", false);
        $outputDir->setRequired(true);
        $outputDir->setLabel("path");
        $this->options->addOption($outputDir);

        // composer.json with the data of the header of the generated files
        $composerOpt = new Value("composer");
        $composerOpt->setLabel("file");
        $composerOpt->setDescription("composer.json with the name, authors and license for the header of the generated " .
            "files (default: the one of the current directory or of its parents)");
        $this->options->addOption($composerOpt);
        $this->setOptionList($this->options);

        // Arguments
        $this->addGrammarArgument();
    }

    public function execute(): void
    {
        /** @var Console $console */
        $console = app();
        $console->showInfo();

        Config::set("code.options.max-k", $this->config->get("max-k"));
        $this->setCodeHeader();

        $args = $this->getActualArguments();

        $grammarfile = $args[0];

        $dom = $this->parseGrammar($grammarfile);

        Terminal::println("Checking EBNF grammar ... ", Terminal::Blue);
        $checker = new CheckGrammar($dom);
        $report = $checker->getReport();
        if ($checker->hasError()) {
            fwrite(STDERR, $checker->buildTextReport($report));
            Terminal::println("Invalid EBNF grammar ... STOP", Terminal::Red);
            exit(1);
        }

        $lang = $this->config->get("lang");
        $languageSupport = $this->langs[$lang];

        Terminal::println("Analysing EBNF grammar ... ", Terminal::Blue);
        /** @var BaseGrammar $grammar */
        $grammar = (new SyntaxGrammar($dom, $languageSupport["grammar"]))->getGrammar();

        $grammar->computeSyntax();
        app()->instance(GrammarInterface::class, $grammar);

        Terminal::println("Generating '$lang' code ... ", Terminal::Blue);
        /** @var PhpBuilderCode $builder */
        $builder = new $languageSupport["builder"]($this->config->get("outputdir"));

        $builder->run($grammar, $dom, $this->config);

        Terminal::println("done.", Terminal::Blue);
    }


    /**
     * Header of the generated files, from the composer.json of the project (anonymous if there is none or it
     * is incomplete, with a warning)
     */
    private function setCodeHeader(): void
    {
        try {
            $warning = CodeHeader::configure(self::Tool, $this->config->get("composer", ""));
        } catch (\InvalidArgumentException $error) {
            Log::critical(ucfirst($error->getMessage()));
        }
        if (!empty($warning)) {
            Log::warning($warning);
        }
    }
}
