<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\App\Commands;


use Ssaezba\GrammarGen\App\Console;
use Ssaezba\GrammarGen\DOM\FilterGrammar;
use Ssaezba\GrammarGen\DOM\HtmlGrammar;
use Ssaezba\AppSupport\Console\OptionList;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Console\Value;
use Ssaezba\AppSupport\Support\Facades\Log;

class MarkDownCommand extends GrammarCommand
{

    /**
     * Code constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->setName("markdown");
        $this->setDescription("Generates grammar documentation in MarkDown using the railroad representation");
        $this->setUsage("markdown [options]");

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
        $outputfile = $this->config->get("output");

        $dom = $this->parseGrammar($grammarfile);

        // Do not document not reachable rules
        $grammarFilter = new FilterGrammar($dom);
        $dom = $grammarFilter->convert(false);

        $html = new HtmlGrammar($dom, true, $outputfile);
        $text = $html->convert();

        $rc = @file_put_contents($outputfile, $text);

        if ($rc === false) {
            Terminal::println("File '$outputfile' cannot be written", Terminal::Red);
            Log::critical("Error while processing the '{$this->getName()}' command");
        } else {
            Terminal::println("File '$outputfile' has been generated", Terminal::Green);
            Terminal::println("");
        }
    }

}