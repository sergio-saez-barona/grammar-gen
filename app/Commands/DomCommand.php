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
use Ssaezba\GrammarGen\DOM\HtmlGrammar;
use Ssaezba\AppSupport\Console\OptionList;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Console\Value;
use Ssaezba\AppSupport\Support\Facades\Log;

class DomCommand extends GrammarCommand
{

    /**
     * Code constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->setName("dom");
        $this->setDescription("Generates a DOM representation of the input EBNF grammar");
        $this->setUsage("dom [options]");

    }

    public function boot()
    {
        // Options
        $this->addGrammarOptions();

        $output = new Value("output", "o");
        $output->setDescription("Output file");
        $output->setRequired(true);
        $this->options->addOption($output);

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

        $outputfile = $this->config->get("output");

        $dom->formatOutput = true;
        $rc = @file_put_contents($outputfile, $dom->saveXML());

        if ($rc === false) {
            Terminal::println("File '$outputfile' cannot be written", Terminal::Red);
            Log::critical("Error while processing the '{$this->getName()}' command");
        } else {
            Terminal::println("File '$outputfile' has been generated", Terminal::Green);
            Terminal::println("");
        }

    }

}