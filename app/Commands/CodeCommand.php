<?php


namespace App\Commands;


use App\Console;
use IGrammar\Lang\CodeBuilder;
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
        // Options
        $this->addGrammarOptions();

        $langOpt = new Value("lang", "L");
        $langOpt->setDescription("Language for the generated code")->setRequired(true);
        $langOpt->setValidValues(array_keys($this->langs));
        $this->options->addOption($langOpt);

        $nsOpt = new Value("ns");
        $nsOpt->setDescription("Parser namespace");
        $nsOpt->setRequired(true);
        $this->options->addOption($nsOpt);

        $modelOpt = new Value("model");
        $modelOpt->setDescription("Model namespace");
        $modelOpt->setRequired(true);
        $this->options->addOption($modelOpt);

        $objectOpt = new Flag("object-process");
        $objectOpt->setDescription("Add code to call the pre/postProcess method just after the creation\n of a given object and before it is returned");
        $objectOpt->setDefault(Config::get("code.options.object-process", true));
        $this->options->addOption($objectOpt);

        $ruleOpt = new Flag("rule-process");
        $ruleOpt->setDescription("Add code to call the beginRule/endRule method before/after each rule");
        $ruleOpt->setDefault(Config::get("code.options.rule-process", true));
        $this->options->addOption($ruleOpt);

        $factoryOpt = new Flag("model-factory");
        $factoryOpt->setDescription("Use a factory method to create model objects");
        $factoryOpt->setDefault(Config::get("code.options.model-factory", false));
        $this->options->addOption($factoryOpt);

        $outputDir = new OutputDirectory("outputdir", "o", false);
        $outputDir->setRequired(true);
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

        Config::load("code");

        $args = $this->getActualArguments();

        $grammarfile = $args[0];

        $dom = $this->parseGrammar($grammarfile);

        $langs = load_config("lang");
        $builderClass = $langs[$this->config->get("lang")];

        /** @var CodeBuilder $builder */
        $builder = new $builderClass($this->config->get("outputdir"));

        $builder->run($dom, $this->config);
    }

}