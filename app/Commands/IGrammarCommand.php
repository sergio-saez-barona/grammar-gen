<?php


namespace App\Commands;

use ItiCps\IGrammar\DOM\ExpandGrammar;
use ItiCps\IGrammar\DOM\SimplifyGrammar;
use ItiCps\Console\InputFile;

use ItiCps\Console\Command;
use ItiCps\Console\OptionList;
use ItiCps\Console\Terminal;

// use ItiCps\IGrammar\EBNF\Scanner;
// use ItiCps\IGrammar\EBNF\Parser;
use ItiCps\IGrammar\Input\Parser;

use ItiCps\Console\Value;
use ItiCps\Support\Facades\Log;

abstract class IGrammarCommand extends Command
{
    protected $options;
    protected $parser;

    protected $filters = [
        "expand" => ExpandGrammar::class,
        "inline" => SimplifyGrammar::class
    ];

    /**
     * IGrammarCommand constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->options = new OptionList();
    }

    protected function addGrammarOptions()
    {
        $filterOpt = new Value("filter", "f");
        $filterOpt->setDescription("Apply a specific filter to the input grammar");
        $filterOpt->setValidValues(array_keys($this->filters));
        // $filterOpt->setMultiple(true);
        $this->options->addOption($filterOpt);
    }

    protected function addGrammarArgument()
    {
        $this->setUsage($this->getUsage() . " <input-grammar>");
        $argument = new InputFile("input-grammar", "The EBNF grammar file", true);
        $this->addArgument($argument);
    }

    protected function parseGrammar($filename)
    {
        Terminal::println("Parsing EBNF grammar from '{$filename}' ...", Terminal::Blue);
        Log::incTab();

        $dom = null;
        $this->parser = new Parser();
        try {
            $dom = $this->parser->parseFile($filename);
        } catch (\Exception $e) {
            Log::critical($e->getMessage());
        }

        Log::decTab();
        Terminal::println("done.", Terminal::Blue);

        if ($this->config->isset("filter")) {
            foreach ((array)$this->config->get("filter") as $filter) {
                Log::info("Applying filter: {$filter}");
                Log::incTab();
                $filterClass = $this->filters[$filter];

                $grammarFilter = new $filterClass($dom);
                $dom = $grammarFilter->convert();
                Log::decTab();
            }
        }

        return $dom;
    }

    protected function getCatalog() {
        return (!is_null($this->parser)) ? $this->parser->getCatalog() : null;
    }
}