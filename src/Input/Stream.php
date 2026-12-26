<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Input;

use Ssaezba\AppSupport\Support\Facades\Log;

class Stream
{
    private $filename;
    private $tokens = [];
    private $index = 0;
    private $debug = false;

    function __construct($filename, array $tokens)
    {
        $this->filename = $filename;
        $this->index = 0;
        $this->tokens = $tokens;

        if (count($this->tokens) == 0 ||
            ($last = end($this->tokens))->type != Token::EOF) {
            $token = new Token;
            $token->type = Token::EOF;
            $token->value = "\n";
            $token->line = 0;
            $token->column = 0;
            $this->tokens[] = $token;
        }
    }

    /**
     * @param bool $debug
     */
    public function setDebug(bool $debug)
    {
        $this->debug = $debug;
    }

    /**
     * @return string
     */
    public function getFilename() : string
    {
        return $this->filename;
    }

    public function expect($type, $value = null)
    {
        $token = $this->current();

        if (!$this->test($type, $value)) {
            $valueStr = "(" . (is_array($value) ? implode(" | ", $value) : (!is_null($value) ? $value : "")) . ")";
            if (is_array($type)) {
                $expected = implode(" | ", array_map("\Ssaezba\GrammarGen\Input\Token::getName", $type)) . " is expected.";
            } else {
                $expected = "";
                if ($type != Token::EOF) {
                    $expected = Token::getName($type) . " $valueStr is expected.";
                }
            }
            $this->syntaxError($token, "Unexpected " . Token::getName($token->type) . " (" . trim($token->value) . "). $expected");
        }

        return $this->next();
    }

    public function current()
    {
        return $this->get($this->index);
    }

    public function get($index)
    {
        if (!isset($this->tokens[$index])) {
            $token = new Token;
            $token->type = Token::EOF;
            $token->value = Token::getName(Token::EOF);
            $token->line = $this->tokens[count($this->tokens) - 1]->line + 1;
            $token->column = 0;
        } else {
            $token = $this->tokens[$index];
        }

        return $token;
    }

    public function test($type, $value = null, $offset = 0)
    {
        $token = $this->look($offset);

        if (is_array($type)) {
            if (!in_array($token->type, $type)) {
                return false;
            }
        } elseif ($token->type != $type) {
            return false;
        }

        if (isset($value)) {
            if (!is_array($value)) {
                if ($value != $token->value) {
                    return false;
                }
            } else {
                if (is_array($value)) {
                    if (!in_array($token->value, $value)) {
                        return false;
                    }
                } elseif ($token->value != $value) {
                    return false;
                }
            }
        }

        return true;
    }

    public function look($offset = 1)
    {
        $index = $this->index + $offset;

        return $this->get($index);
    }

    public function syntaxError($token, $message)
    {
        // debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        throw new \Exception(\basename($this->filename) . ":{$token->line}:{$token->column}: Syntax error. $message");
    }

    public function next()
    {
        $token = $this->current();

        if ($this->debug && in_array($token->type, [Token::IDENT, Token::STRING, Token::SYMBOL])) {
            Log::debug(Token::getName($token) . ": '{$token->value}'");
        }

        if ($token->type != Token::EOF) {
            $this->index++;
        }
        return $token;
    }

    /**
     * Performs a test and consumes the token on success.
     *
     * @param $type
     * @param null $value
     * @return bool
     */
    public function check($type, $value = null)
    {
        return $this->ignore($type, $value);
    }

    /**
     * Performs a test and consumes the token on success.
     *
     * @param $type
     * @param null $value
     * @return bool
     */
    public function ignore($type, $value = null)
    {
        if ($this->test($type, $value)) {
            return $this->next();
        }

        return null;
    }

}
