<?php


namespace App\Commands;


use App\Console;
use ItiCps\Console\Terminal;
use ItiCps\IGrammar\Contracts\GrammarInterface;
use ItiCps\IGrammar\DOM\CheckGrammar;
use ItiCps\IGrammar\DOM\SyntaxGrammar;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\Output\CodeBuilder;
use ItiCps\IGrammar\Output\ebnf\EBNFGrammar;
use ItiCps\IGrammar\Output\Php\PhpBuilderCode;
use ItiCps\IGrammar\Syntax\SyntaxTable;
use ItiCps\Console\Flag;
use ItiCps\Console\OutputDirectory;
use ItiCps\Console\Value;
use ItiCps\IGrammar\DOM\SyntaxGrammar;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\Output\Php\PhpBuilderCode;
use ItiCps\Support\Facades\Config;

class GenerateCommand extends IGrammarCommand
{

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
        Config::load("code");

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
        $modelOpt->setDescription("Model namespace");
        $modelOpt->setRequired(true);
        $modelOpt->setLabel("namespace");
        $this->options->addOption($modelOpt);

        $factoryOpt = new Flag("model-factory");
        $factoryOpt->setDescription("Use a factory method to create model objects");
        $factoryOpt->setDefault(Config::get("code.options.model-factory", false));
        $this->options->addOption($factoryOpt);

        $scannerOpt = new Flag("scanner-code");
        $scannerOpt->setDescription("Includes code for extending the scanner behaviour");
        $scannerOpt->setDefault(Config::get("code.options.scanner-code", true));
        $this->options->addOption($scannerOpt);

        $parserOpt = new Flag("parser-code");
        $parserOpt->setDescription("Includes code for extending the parser behaviour");
        $parserOpt->setDefault(Config::get("code.options.parser-code", true));
        $this->options->addOption($parserOpt);

        $maxKOpt = new Value("max-k", "k");
        $maxKOpt->setDescription("Maximum allowed lookahead value for a valid LL(k) grammar");
        $maxKOpt->setDefault(Config::get("code.options.max-k", 2));
        $maxKOpt->setLabel("number");
        $this->options->addOption($maxKOpt);

        $outputDir = new OutputDirectory("outputdir", "o", false);
        $outputDir->setRequired(true);
        $outputDir->setLabel("path");
        $this->options->addOption($outputDir);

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

        $args = $this->getActualArguments();

        $grammarFile = $args[0];

        $dom = $this->parseGrammar($grammarFile);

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

}