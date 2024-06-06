<?php

namespace ItiCps\IGrammar\Input;

use ItiCps\Support\Facades\Log;

abstract class BaseParser
{
    protected $filename;
    //* @var Stream $stream
    protected $stream;

    /** @var \DOMDocument $dom */
    protected $dom;

    public function parseFile(string $filename, bool $debug = false)
    {
        $this->dom = null;
        $this->filename = basename($filename);

        $scanner = new Scanner();
        $this->stream = $scanner->scanFile($filename);

        $this->stream->setDebug($debug);

        $this->init();
        $this->parseMainRule();

        return $this->dom;
    }

    protected function getStream()
    {
        return $this->stream;
    }

    abstract protected function init();

    abstract protected function parseMainRule();

    /**** Helper methods ****/

    protected function getLocation(Token $token): string
    {
        return "{$this->filename}:{$token->line}:{$token->column}";
    }

    protected function syntaxError($token, $message)
    {
        // debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        Log::error($this->getLocation($token) . ": Syntax error. $message.");
        die("\nParsing of '{$this->filename}' stopped.\n");
    }

}