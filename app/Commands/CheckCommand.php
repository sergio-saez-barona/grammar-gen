<?php


namespace App\Commands;


use App\Console;
use ItiCps\IGrammar\DOM\CheckGrammar;
use ItiCps\IGrammar\DOM\SyntaxGrammar;
use ItiCps\IGrammar\Syntax\SyntaxTable;
use ItiCps\Support\Facades\Config;

class CheckCommand extends IGrammarCommand
{

    /**
     * Code constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->setName("check");
        $this->setDescription("Checks that the input EBNF grammar is correct");
        $this->setUsage("check");

    }

    public function boot(): void
    {
        // Arguments
        $this->addGrammarArgument();
    }

    public function execute(): void
    {
        /** @var Console $console */
        $console = app();
        $console->showInfo();

        $args = $this->getActualArguments();

        $grammarfile = $args[0];

        $dom = $this->parseGrammar($grammarfile);

        var_dump((new SyntaxGrammar($dom, "grammar"))->getSyntax());

        Config::load("code");

        $syntax = new SyntaxTable($dom);
        $syntax->computeSyntax();

        $checker = new CheckGrammar($dom);
        $report = $checker->getReport();
        fwrite(STDERR, $checker->buildTextReport($report));
    }

}