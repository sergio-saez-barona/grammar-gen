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
use Ssaezba\GrammarGen\DOM\CheckGrammar;
use Ssaezba\GrammarGen\DOM\SyntaxGrammar;
use Ssaezba\GrammarGen\Syntax\SyntaxTable;
use Ssaezba\AppSupport\Support\Facades\Config;

class CheckCommand extends GrammarCommand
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


        // $syntax = new SyntaxTable($dom);
        // $syntax->computeSyntax();

        $checker = new CheckGrammar($dom);
        $report = $checker->getReport();
        fwrite(STDERR, $checker->buildTextReport($report));
    }

}