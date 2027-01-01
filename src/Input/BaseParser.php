<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Input;

use Ssaezba\GrammarGen\Contracts\ParserInterface;
use Ssaezba\AppSupport\Support\Facades\Log;
use JetBrains\PhpStorm\NoReturn;

abstract class BaseParser implements ParserInterface
{
    protected string $filename;
    protected Stream $stream;
    protected ?\DOMDocument $dom;

    public function parseFile(string $filename, bool $debug = false): ?\DOMDocument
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

    protected function getStream(): Stream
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

    #[NoReturn]
    protected function syntaxError($token, $message): void
    {
        // debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        Log::error($this->getLocation($token) . ": Syntax error. $message.");
        die("\nParsing of '{$this->filename}' stopped.\n");
    }

}