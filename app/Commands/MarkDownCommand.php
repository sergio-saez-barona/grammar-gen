<?php


namespace App\Commands;


use App\Console;
use IGrammar\DOM\HtmlGrammar;
use ItiCps\Console\OptionList;
use ItiCps\Console\Terminal;
use ItiCps\Console\Value;
use ItiCps\Support\Facades\Log;

class MarkDownCommand extends IGrammarCommand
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
        $options = new OptionList();

        $output = new Value("output", "o");
        $output->setDescription("Output file");
        $output->setRequired(true);
        $options->addOption($output);

        $this->setOptionList($options);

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