<?php


namespace App\Commands;


use App\Console;
use IGrammar\Syntax\SyntaxTable;
use ItiCps\Support\Facades\Log;
use IGrammar\DOM\CheckGrammar;

class CheckCommand extends IGrammarCommand
{

    private $langs = [];

    /**
     * Code constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->langs = load_config("lang");

        $this->setName("check");
        $this->setDescription("Checks that he provided EBNF grammar is correct");
        $this->setUsage("check");

    }

    public function boot()
    {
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
        $syntax->computeFirst();

        $checker = new CheckGrammar($dom);
        $report = $checker->getReport();
        fwrite(STDERR, $checker->buildTextReport($report));
    }

}