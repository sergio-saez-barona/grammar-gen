<?php


namespace App\Commands;


use App\Console;
use IGrammar\Lang\CodeBuilder;
use IGrammar\Syntax\SyntaxTable;
use ItiCps\Console\Flag;
use ItiCps\Console\Option;
use ItiCps\Console\OptionList;
use ItiCps\Console\OutputDirectory;
use ItiCps\Console\Value;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;

class CodeCommand extends IGrammarCommand
{

    private $langs = [];

    /**
     * Code constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->langs = load_config("lang");

        $this->setName("code");
        $this->setDescription("Generates parser template code in the selected high level language");
        $this->setUsage("code [options]");

    }

    public function boot()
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

        $ruleOpt = new Flag("rule-process");
        $ruleOpt->setDescription("Add code to call the beginRule/endRule method before/after each rule");
        $ruleOpt->setDefault(Config::get("code.options.rule-process", true));
        $this->options->addOption($ruleOpt);

        $factoryOpt = new Flag("model-factory");
        $factoryOpt->setDescription("Use a factory method to create model objects");
        $factoryOpt->setDefault(Config::get("code.options.model-factory", false));
        $this->options->addOption($factoryOpt);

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

    public function execute()
    {
        /** @var Console $console */
        $console = app();
        $console->showInfo();

        $args = $this->getActualArguments();

        $grammarfile = $args[0];

        $dom = $this->parseGrammar($grammarfile);

        $syntax = new SyntaxTable($dom);
        $syntax->computeSyntax();

        $builderClass = $this->langs[$this->config->get("lang")];

        /** @var CodeBuilder $builder */
        $builder = new $builderClass($this->config->get("outputdir"));

        $builder->run($dom, $syntax, $this->config, $this->getCatalog());
    }

}