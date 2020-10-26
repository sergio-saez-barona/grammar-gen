<?php


namespace App\Commands;


use App\Console;
use ItiCps\Console\OptionList;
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

        $options = new OptionList();

        $langOpt = new Value("lang", "L");
        $langOpt->setDescription("Language for the generated code")->setRequired(true);
        $langOpt->setValidValues(array_keys($this->langs));
        $options->addOption($langOpt);

        $this->setOptionList($options);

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

        $dom->formatOutput = true;
        echo $dom->saveXML();

    }

}