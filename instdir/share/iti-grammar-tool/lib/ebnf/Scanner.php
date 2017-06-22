<?php

/**
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * @license http://www.gnu.org/licenses/ GNU General Public License
 * @author  Vincent Tscherter <tscherter@karmin.ch>
 * @author  Sven Strittmatter <ich@weltraumschaf.de>
 * @package ebnf
 */

namespace ebnf;

/**
 * @see Token
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Token.php';
/**
 * @see Position
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Position.php';
/**
 * @see ScannerHelper
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . 'ScannerHelper.php';

use \Exception;

/**
 * Scanns an input string for EBNF syntax tokens.
 *
 * This class implements a standard lexical scanner pattern with one
 * character lookahead and interaotr interface for receiving token by token.
 *
 * Example:
 * <code>
 * <?php
 * $grammar = "..."; // the EBNF grammar
 * try {
 *     $scanner = new Scanner($grammar);
 *
 *     while ($scanner->hasNextToken()) {
 *         $scanner->nextToken();
 *         $token = $scanner->currentToken();
 *         echo($token->__toString()) . PHP_EOL;
 *     }
 * } catch (SyntaxtException $e) {
 *     echo $e . PHP_EOL;
 * }
 * </code>
 *
 * @package ebnf
 * @version 1.2.0
 */
class Scanner {

    /**
     * Grammar string.
     *
     * @var string
     */
    private $input;

    /**
     * File from where the gramamr comes.
     *
     * @var string
     */
    private $file;

    /**
     * Current character position.
     *
     * @var int
     */
    private $currentCharacter;

    /**
     * Length of input.
     *
     * @var int
     */
    private $inputLength;

    /**
     * The actual scanned column.
     * Begins on 1 on each new line.
     *
     * @var int
     */
    private $column;

    /**
     * The actual scanned line.
     * Begins at 1.
     *
     * @var int
     */
    private $line;

    /**
     * Indicates the current token.
     *
     * @var int
     */
    private $currentToken;

    /**
     * Collects all scanned tokens.
     *
     * @var array
     */
    private $tokens;
    
    private $logger= null;
    
    private $foundTokens= array();
    
    private $currentComment= "";
    private $pendingComment= false;

    /**
     * Initializes the scanner with a grammar string.
     *
     * Can take an optional file frome where the input strims was loaded.
     * This is only for error handling.
     *
     * @param string $input The input string to scann.
     * @param string $file  The optional file name. Only neccessary for error reporting.
     */
    public function __construct($input, $file = null, $logger= null) {
        $this->input = (string) $input;

        if ($file !== null) {
            $this->file = (string) $file;
        }

        if ($logger !== null) {
            $this->logger = $logger;
        } else {
            $this->logger = $this;
        }

        $this->currentCharacter = -1;
        $this->currentToken     = -1;
        $this->inputLength      = strlen($this->input);

        $this->column = 0;
        $this->line   = 1;
        $this->tokens = array();
    }
    
    /**
     * Dump a string of Tokens from a given token
     */
    public function dumpTokensFrom($index) {
	$text= "";
	
	for($i= $index; $i<=$this->currentToken; $i++) {
	    $text .= "\t{$this->tokens[$i]->__toString()}\n";
	} // endfor
	
	return $text;
    }

    /**
     * Returns a given Token
     */
    public function getTokenAt($index) {

	return $this->tokens[$index];
    }

    /**
     * Returns the file from where the input stream comes.
     *
     * May be null.
     *
     * @return string
     */
    public function getFile() {
        return $this->file;
    }

    /**
     * Retruns if there is a next character in the input stream.
     *
     * @return bool
     */
    private function hasNextCharacter() {
        return $this->currentCharacter < $this->inputLength - 1;
    }

    /**
     * Increments the character cursor.
     *
     * @return void
     */
    private function nextCharacter() {
        $this->currentCharacter++;
        $this->column++;
    }

    /**
     * Returns the character at the current cursor from the input stream.
     *
     * @return string
     */
    private function currentCharacter() {
        return $this->input[$this->currentCharacter];
    }

    /**
     * Decrements the character cursor.
     *
     * @return void
     */
    private function backupCharacter() {
        $this->currentCharacter--;
        $this->column--;
    }

    /**
     * Returns next character without advancing the cursor.
     *
     * @return string
     */
    private function peekCharacter() {
        $c = "";

        if ($this->hasNextCharacter()) {
            $this->nextCharacter();
            $c = $this->currentCharacter();
            $this->backupCharacter();
        }

        return $c;
    }

    /**
     * Shows an error message with the current {Position} in the input stream.
     *
     * @param string $msg Error message string.
     *
     * @return void
     */
    public function raiseError($msg) {
        $pos = $this->createPosition();
        throw new Exception("$pos: Lexical error: {$msg}.");
    }

    /**
     * Creates a {Position} from the current line and column in the input stream.
     *
     * @return Position
     */
    protected function createPosition() {
        return new Position($this->line, $this->column, $this->file);
    }

    /**
     * Returns the current scanned token. May be null if never {nextToken()}
     * was called.
     *
     * @return Token
     */
    public function currentToken() {
        if (isset($this->tokens[$this->currentToken])) {
            return $this->tokens[$this->currentToken];
        }

        return null;
    }

    public function currentIndex() {
        return $this->currentToken;
    }

    /**
     * Returns the nth token backwards from the actual token.
     *
     * @param int $cnt How many tokens to backtrack. Default is 1.
     *
     * @return Token
     */
    public function backtrackToken($cnt = 1) {
        $index = $this->currentToken - $cnt;

        if (isset($this->tokens[$index])) {
            return $this->tokens[$index];
        }

        $tCnt = count($this->tokens);
        throw new \InvalidArgumentException("Can't backup token on positon -{$cnt}! There are only {$tCnt} tokens.");
    }

    /**
     * Returns if there are more tokens. This is allways true if never {nextToken()}
     * was called. No more tokens are indicated if the current token is of type {Token::EOF}.
     *
     * @return bool
     */
    public function hasNextToken() {
        if (null === $this->currentToken()) {
            return true;
        }

        return $this->currentToken()->getType() !== Token::EOF;
    }

    /**
     * Returns the next token without advancing the internal pointer (aka. lookahead).
     *
     * A call to {nextToken()} will return this token ahead.
     *
     * @return Token
     */
    public function peekToken() {
        $this->nextToken();
        $this->currentToken--;

        if ($this->currentToken < 0) {
            $this->currentToken = 0;
        }

        return $this->tokens[$this->currentToken + 1];
    }
    
    public function hasComment() {
      return $this->pendingComment;
    }
    
    public function getComment() {
	if ($this->pendingComment) {
	    $text= $this->currentComment;
	    $this->currentComment= "";
	    $this->pendingComment= false;
	    return $text;
	} else {
	    return false;
	} // endif
    }

    /**
     * Start the scanning of the next token.
     *
     * This method should be called until {hasNextToken()} returns false.
     *
     * @return void
     */
    public function nextToken() {
        if ($this->currentToken > -1 && $this->currentToken < (count($this->tokens) - 1)) {
            // recover backtracked tokens.
            $this->currentToken++;
            return;
        }

        while ($this->hasNextCharacter()) {
            $this->nextCharacter();

            if (ScannerHelper::isUpperAlpha($this->currentCharacter())) {
                $this->tokens[] = $this->scanTokenId();
                $this->currentToken++;
                return;
            } else if (ScannerHelper::isLowerAlpha($this->currentCharacter())) {
                $this->tokens[] = $this->scanIdentifier();
                $this->currentToken++;
                return;
            } else if (ScannerHelper::isQuote($this->currentCharacter())) {
                $this->tokens[] = $this->scanLiteral();
                $this->currentToken++;
                return;
            } else if (ScannerHelper::isOperator($this->currentCharacter())) {
                if ("(" === $this->currentCharacter() && "*" === $this->peekCharacter()) {
                    $this->currentComment .= $this->scanMultiLineComment() . "\n";
                    $this->pendingComment= true;
                } else if ("-" === $this->currentCharacter() && "-" === $this->peekCharacter()) {
                    $this->currentComment .= $this->scanSingleLineComment() . "\n";
                    $this->pendingComment= true;
                } else if ("<" === $this->currentCharacter()) {
                    $this->tokens[] = $this->scanUserDefined();
                    $this->currentToken++;
                    return;
                } else {
                    $this->tokens[] = $this->scanOperator();
                    $this->currentToken++;
                    return;
                }
                // @codingStandardsIgnoreStart
            } else if (ScannerHelper::isWhiteSpace($this->currentCharacter())) {
                // ignore white spaces
            } else if (!ScannerHelper::isAlpha($this->currentCharacter()) &&
                       !ScannerHelper::isOperator($this->currentCharacter())) {
                $this->tokens[] = $this->scanRegexp();
                $this->currentToken++;
                return;
            } else {
                // @codingStandardsIgnoreEnd
                $this->raiseError("Invalid character '{$this->currentCharacter()}'");
            }

            $this->checkNewline();
        }

        $this->tokens[] = new Token(Token::EOF, "", $this->createPosition());
        $this->currentToken++;
    }

    /**
     * Checks if the current character is a new line character (\n or \r)
     * and if it is increments the line counter and resets the column counter to 0.
     *
     * @return void
     */
    private function checkNewline() {
        if ("\n" === $this->currentCharacter() || "\r" === $this->currentCharacter()) {
            $this->line++;
            $this->column = 0;
        }
    }

    /**
     * Scanns an identifier (in lowercase) [a-z\-_].
     *
     * @return Token
     */
    private function scanIdentifier() {
        $pos = $this->createPosition();
        $str = $this->currentCharacter();

        while ($this->hasNextCharacter()) {
            $this->nextCharacter();

            if (ScannerHelper::isLowerAlphaNum($this->currentCharacter()) ||
                ScannerHelper::isEquals($this->currentCharacter(), array("-", "_"))) {
                $str .= $this->currentCharacter();
            } else {
                $this->backupCharacter();
                break;
            }
        }

        return new Token(Token::IDENTIFIER, $str, $pos);
    }

    /**
     * Scanns a tokenid (in uppercase) [A-Z\-_].
     *
     * @return Token
     */
    private function scanTokenId() {
        $pos = $this->createPosition();
        $str = $this->currentCharacter();

        while ($this->hasNextCharacter()) {
            $this->nextCharacter();

            if (ScannerHelper::isUpperAlphaNum($this->currentCharacter()) ||
                ScannerHelper::isEquals($this->currentCharacter(), array("-", "_"))) {
                $str .= $this->currentCharacter();
            } else {
                $this->backupCharacter();
                break;
            }
        }

        return new Token(Token::TOKENID, $str, $pos);
    }

    /**
     * Scanns a Regexp (any character between non-alpha delimiters, 
     * e.g. /regexp/, #regexp#,  @regexp@, %regexp%
     *
     * @return Token
     */
    private function scanRegexp() {
        $pos   = $this->createPosition();
        $start = $this->currentCharacter();
        $str   = $start;

        while ($this->hasNextCharacter()) {
            $this->nextCharacter();
            $str .= $this->currentCharacter();

            // Ensure that regexp is terminated by the start delimiter.
            if (!ScannerHelper::isAlpha($this->currentCharacter()) &&
                !ScannerHelper::isOperator($this->currentCharacter()) && 
                $this->currentCharacter() === $start) {
                break;
            }
        }

        return new Token(Token::REGEXP, $str, $pos);
    }

    /**
     * Scanns a literal (any character inside single or double quotes.
     *
     * @return Token
     */
    private function scanLiteral() {
        $pos   = $this->createPosition();
        $start = $this->currentCharacter();
        $str   = $start;

        while ($this->hasNextCharacter()) {
            $this->nextCharacter();
            if (!ScannerHelper::isNewline($this->currentCharacter())) {
               $str .= $this->currentCharacter();
            } else {
               $this->raiseError("New-line character are not allowed within a string");
            } // endif

            // Ensure that a literal opened with " is not terminated by ' and vice versa.
            if (ScannerHelper::isQuote($this->currentCharacter()) && $this->currentCharacter() === $start) {
                break;
            }
        }

        return new Token(Token::LITERAL, $str, $pos);
    }

    /**
     * Scan a comment (any character inside '(*' and '*)'.
     *
     * @return Token
     */
    private function scanMultiLineComment() {
        $pos = $this->createPosition();
        $str = "";
        $this->nextCharacter(); // Discard "("
        $this->nextCharacter(); // Discard "*"

        while ($this->hasNextCharacter()) {
	    if ("*" === $this->currentCharacter() 
		and ")" === $this->peekCharacter())
		break;

            $str .= $this->currentCharacter();
            $this->checkNewline();
            $this->nextCharacter();
        }

        $this->nextCharacter(); // Discard "*"
	// Next ")" will be discarded in the main loop

        return trim($str);
    }

    /**
     * Scan a comment (any character between '--' and a newline character.
     *
     * @return Token
     */
    private function scanSingleLineComment() {
        $pos = $this->createPosition();
        $str = "";
        $this->nextCharacter(); // Discard first "-"
      // Second "-" will be discarded inside the loop
	
        while ($this->hasNextCharacter()) {
            $this->nextCharacter();
            $str .= $this->currentCharacter();

            if (ScannerHelper::isNewline($this->currentCharacter())) {
		// checkNewLine is performed in the main loop
                break;
            }
        }

        return rtrim($str);
    }

    /**
     * Scans an user-defined factor.
     *
     * @return Token
     */
   private function scanUserDefined() {
      $pos = $this->createPosition();
      $str = "";
      
      if (!$this->hasNextCharacter()) {
         $this->raiseError("EOF found while parsing an user-defined factor", $pos);
      } // endif
      $this->nextCharacter(); // Discard "<"

      while ($this->currentCharacter() != ">") {
         $str .= $this->currentCharacter();
         if (!$this->hasNextCharacter()) {
            $this->raiseError("EOF found while parsing an user-defined factor", $pos);
         } // endif
         $this->nextCharacter();
      } // endwhile

      // Character ">" will be discarded in the main loop

      return new Token(Token::USERDEF, $str, $pos);
    }

    /**
     * Scan a operator.
     *
     * @return Token
     */
    private function scanOperator() {
        $pos  = $this->createPosition();
        $str  = $this->currentCharacter();

        if (":" === $this->currentCharacter()) {
            $this->nextCharacter();
            while (in_array($this->currentCharacter(), array(":", "="))) {
                $str .= $this->currentCharacter();
                $this->nextCharacter();
            } // endwhile

            $this->checkNewline();
        } // endif

        return new Token(Token::OPERATOR, $str, $pos);
    }

}
