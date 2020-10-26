<?php


namespace App\Commands;

use ItiCps\Console\InputFile;

use ItiCps\Console\Command;
use ItiCps\Console\Terminal;
use IGrammar\EBNF\Scanner;
use IGrammar\EBNF\Parser;

use ItiCps\Support\Facades\Log;

abstract class IGrammarCommand extends Command
{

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

        /* Read input file */
        $input = file_get_contents($filename);

        if (false === $input || empty($input)) {
            Log::critical("Content from EBNF file '{$filename}' cannot be read!");
        } /* endif */

        /* Parse EBNF grammar */
        $dom = null;
        $scanner = new Scanner($input, $filename);
        $parser = new Parser($scanner);
        try {
            $dom = $parser->parse();
        } catch (\Exception $e) {
            Log::critical($e->getMessage());
        }

        Log::decTab();
        Terminal::println("done.", Terminal::Blue);

        return $dom;
    }
}