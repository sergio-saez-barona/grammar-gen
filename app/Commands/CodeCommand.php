<?php


namespace App\Commands;


use App\Console;
use IGrammar\Lang\CodeBuilder;
use ItiCps\Console\OptionList;
use ItiCps\Console\OutputDirectory;
use ItiCps\Console\Value;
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

        // Options
        $options = new OptionList();

        $langOpt = new Value("lang", "L");
        $langOpt->setDescription("Language for the generated code")->setRequired(true);
        $langOpt->setValidValues(array_keys($this->langs));
        $options->addOption($langOpt);

        $outputDir = new OutputDirectory("outputdir", "o", true);
        $outputDir->setRequired(true);
        $options->addOption($outputDir);

        $this->setOptionList($options);

        // Arguments
        $this->addGrammarArgument();


    }

    public function boot()
    {

    }

    public function execute()
    {
        /** @var Console $console */
        $console = app();
        $console->showInfo();

        $args = $this->getActualArguments();

        $grammarfile = $args[0];

        $dom = $this->parseGrammar($grammarfile);

        $langs = load_config("lang");
        $builderClass = $langs[$this->config->get("lang")];

        /** @var CodeBuilder $builder */
        $builder = new $builderClass($this->config->get("outputdir"));

        $builder->run($dom);
    }

}