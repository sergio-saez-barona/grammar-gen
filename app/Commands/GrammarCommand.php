<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\App\Commands;

use Ssaezba\AppSupport\Console\Command;
use Ssaezba\AppSupport\Console\InputFile;
use Ssaezba\AppSupport\Console\OptionList;
use Ssaezba\AppSupport\Console\Terminal;
use Ssaezba\AppSupport\Console\Value;
use Ssaezba\GrammarGen\Contracts\ParserInterface;
use Ssaezba\GrammarGen\DOM\ExpandGrammar;
use Ssaezba\GrammarGen\DOM\SimplifyGrammar;
use Ssaezba\AppSupport\Support\Facades\Log;

abstract class GrammarCommand extends Command
{
    protected OptionList $options;
    protected ?ParserInterface $parser = null;

    protected array $filters = [
        "expand" => ExpandGrammar::class,
        "inline" => SimplifyGrammar::class
    ];

    /**
     * GrammarCommand constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->options = new OptionList();
    }

    protected function addGrammarOptions(): void
    {
        $filterOpt = new Value("filter", "f");
        $filterOpt->setDescription("Apply a specific filter to the input grammar");
        $filterOpt->setValidValues(array_keys($this->filters));
        // $filterOpt->setMultiple(true);
        $this->options->addOption($filterOpt);
    }

    protected function addGrammarArgument(): void
    {
        $this->setUsage($this->getUsage() . " <input-grammar>");
        $argument = new InputFile("input-grammar", "The EBNF grammar file", true);
        $this->addArgument($argument);
    }

    protected function parseGrammar($filename)
    {
        Terminal::println("Parsing EBNF grammar from '{$filename}' ...", Terminal::Blue);

        $dom = null;
        $this->parser = app("parser");
        try {
            $dom = $this->parser->parseFile($filename);
        } catch (\Exception $e) {
            Log::critical($e->getMessage());
        }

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

    protected function getCatalog(): ?array
    {
        return (!is_null($this->parser)) ? $this->parser->getCatalog() : null;
    }
}