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
 * @see Type
 */
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Type.php';

use \Exception;
use \DOMDocument;
use \DOMElement;
use ebnf\Type;

/**
 * Parses a stream of EBNF tokens and generate a XML DOM tree.
 *
 * This class provides only one public method which provides returns
 * the syntax tree as XML DOM tree.
 *
 * @package ebnf
 * @version 1.2.0
 */
class Parser {

    const DEFAULT_META = "xis/ebnf v2.0 http://wiki.karmin.ch/ebnf/ gpl3";

    /**
     * Used to receive the tokens.
     *
     * @var Scanner
     */
    private $scanner;
    /**
     * Abstract syntax tree in XML.
     *
     * @deprecated
     * @var DOMDocument
     */
    private $dom;
    
    private $debugIndex= 0;
    
    private $commentText= "";

    /**
     * Initialized with a scanner which produced the token stream.
     *
     * @param Scanner $scanner Provides the token stream.
     */
    public function __construct(Scanner $scanner) {
        $this->scanner = $scanner;
        $this->dom     = new DOMDocument();
    }

    /**
     * Parses the EBNF tokens and returns a syntax tree as DOMDocument object on success.
     *
     * @return DOMDocument
     */
    public function parse() {
        $syntax = $this->dom->createElement(Type::SYNTAX);
        $this->scanner->nextToken();

        $syntax->setAttribute('type', "ebnf");
        $syntax->setAttribute('meta', self::DEFAULT_META);
  
        $commentText= false;
        while ($this->scanner->hasNextToken()) {
         $commentText= $this->scanner->getComment();
	    
            if ($this->scanner->currentToken()->isType(Token::IDENTIFIER)) {
                $rules = $this->parseRule();
                if ($commentText !== false) {
                    $rules->setAttribute('comment', $commentText);
                }
                $syntax->appendChild($rules);
                $this->scanner->nextToken();
            } elseif ($this->scanner->currentToken()->isType(Token::TOKENID)) {
                $rules = $this->parseTokenDef();
                if ($commentText !== false) {
                    $rules->setAttribute('comment', $commentText);
                }
                $syntax->appendChild($rules);
                $this->scanner->nextToken();
            } else {
                break;
            }
        }

        if ($this->scanner->hasNextToken()) {
            $this->raiseError("Syntax must end with 'EOF' but saw '{$this->scanner->currentToken()->getValue()[0]}'");
        }

        $this->dom->appendChild($syntax);

        return $this->dom;
    }

    /**
     * Parses an EBNF production: rule = identifier ( ":" | "::" | "::=" | ":==" ) expression ( "." | ";" ) .
     *
     * @return DOMElement
     */
    private function parseRule() {
        if (!$this->scanner->currentToken()->isType(Token::IDENTIFIER)) {
            $this->raiseError("Production must start with an identifier");
        }

//	echo "RULE: " . $this->scanner->currentToken()->__toString() . "\n";

        $this->debugIndex= $this->scanner->currentIndex();

        $production = $this->dom->createElement(Type::RULE);
        $production->setAttribute('id', $this->scanner->currentToken()->getValue());
        $production->setAttribute('name', $this->scanner->currentToken()->getValue());
        $production->setAttribute('position', $this->scanner->currentToken()->getPosition());

        $this->scanner->nextToken();

        if (!$this->assertTokens($this->scanner->currentToken(), Token::OPERATOR, array(":", "::", "::=", ":=="))) {
            $this->raiseError("Identifier must be followed by ':', '::', '::=', ':=='");
        }

        $this->scanner->nextToken();
        $expressions = $this->parseExpression();
        $production->appendChild($expressions);

        if (!$this->assertTokens($this->scanner->currentToken(), Token::OPERATOR, array(".", ";"))) {
            $this->raiseError("Rule must end with '.' or ';'", $this->scanner->backtrackToken(2)->getPosition(true));
        }

        return $production;
    }

    /**
     * Parses an EBNF tokenid definition: tokendef = tokenid ( "=" | ":==" | ":" ) lexexpr ( "." | ";" ) .
     *
     * @return DOMElement
     */
    private function parseTokenDef() {
        if (!$this->scanner->currentToken()->isType(Token::TOKENID)) {
            $this->raiseError("Production must start with a tokenid");
        }

        $production = $this->dom->createElement(Type::TOKENDEF);
        $production->setAttribute('id', $this->scanner->currentToken()->getValue());
        $production->setAttribute('name', $this->scanner->currentToken()->getValue());
        $production->setAttribute('position', $this->scanner->currentToken()->getPosition());

        $this->scanner->nextToken();

        if (!$this->assertTokens($this->scanner->currentToken(), Token::OPERATOR, array(":", "::", "::=", ":=="))) {
            $this->raiseError("TokenId must be followed by ':', '::', '::=', ':=='");
        }

        $this->scanner->nextToken();
        $expressions = $this->parseLexexpr();
        $production->appendChild($expressions);

        if (!$this->assertTokens($this->scanner->currentToken(), Token::OPERATOR, array(".", ";"))) {
            $msg= "TokenDef must end with '.' or ';' ('". $this->scanner->currentToken()->getValue() ."' found)";
            $this->raiseError($msg, $this->scanner->backtrackToken(2)->getPosition(true));
        }

        return $production;
    }

    private function getComment() {        
        while ($this->scanner->currentToken()->isType(Token::COMMENT)) {
           if (!$hasComment)
              $this->commentText = trim($this->scanner->currentToken()->getValue(), "(*) -");
           else
              $this->commentText .= "\n" . trim($this->scanner->currentToken()->getValue(), "(*) -");
           $this->scanner->nextToken();
           $this->hasComment= true;
        } // endwhile

    } // end getComment
       
    private function setComment($node, $commentText) {
        
        if ($commentText !== false) {
           $node->setAttribute('comment', $commentText);
        } // endif
        
    } // end getComment
       

    /**
     * Parses an EBNF expression: expression = term { "|" term } .
     *
     * @throws SyntaxtException
     * @return DOMElement
     */
    private function parseExpression() {
        $choice = $this->dom->createElement(Type::CHOICE);

	$commentText= $this->scanner->getComment();
        
        // Check for comments
        $term  = $this->parseTerm();
        $this->setComment($term, $commentText);  
        $choice->appendChild($term);
        $mul = false;

        // Check for comments
        $this->getComment();

        while ($this->assertToken($this->scanner->currentToken(), Token::OPERATOR, '|')) {
            $this->scanner->nextToken();

            // Comment for next element, after |
	    $commentText= $this->scanner->getComment();

            $term  = $this->parseTerm();
            $this->setComment($term, $commentText);  

            $choice->appendChild($term);
            $mul = true;            
        }

        if ($mul) {
            return $choice;
        }

        return $choice->removeChild($choice->firstChild);
    }

    /**
     * Parses an EBNF lex expression: lexexpr = literal { "|" literal } .
     *
     * @throws SyntaxtException
     * @return DOMElement
     */
    private function parseLexexpr() {
        $choice = $this->dom->createElement(Type::CHOICE);

        $term  = $this->parseLexterm();
        $choice->appendChild($term);
        $this->scanner->nextToken();
        $mul = false;
        
        while ($this->assertToken($this->scanner->currentToken(), Token::OPERATOR, '|')) {
            $this->scanner->nextToken();
            $term  = $this->parseLexterm();
            $choice->appendChild($term);
            $this->scanner->nextToken();        
            $mul = true;
        }

        if ($mul) {
            return $choice;
        }

        return $choice->removeChild($choice->firstChild);
    }

    /**
     * Parses an EBNF term: term = factor { factor } .
     *
     * @throws SyntaxtException
     * @return DOMElement
     */
    private function parseTerm() {
        $sequence = $this->dom->createElement(Type::SEQUENCE);
        $factor   = $this->parseFactor();
        $sequence->appendChild($factor);
        $this->scanner->nextToken();
        $mul = false;

        while ($this->scanner->currentToken()->isNotEquals(array(';', '.', '=', '|', ')', ']', '}')) and
               !$this->scanner->currentToken()->isType(Token::COMMENT)) {
            $factor   = $this->parseFactor();
            $sequence->appendChild($factor);
            $this->scanner->nextToken();
            $mul = true;
        } // endwhile

        if ($mul) {
            return $sequence;
        }

        return $sequence->removeChild($sequence->firstChild);
    }

   private function create_factor_group($expression, $namedFactor=false, $factorName="") {
      /* GROUP */
      $factor = $this->dom->createElement(Type::GROUP);
      $factor->appendChild($expression);
      if ($namedFactor) {
         $factor->setAttribute('name', $factorName);
      } // endif

      return $factor;

   }

   private function create_factor_option($expression, $namedFactor=false, $factorName="") {
      /* OPTION */
      $option = $this->dom->createElement(Type::OPTION);
      $option->appendChild($expression);
      if ($namedFactor) {
         $option->setAttribute('name', $factorName);
      }

      return $option;
   }

   private function create_factor_repeat($expression, $min_repeat, $namedFactor=false, $factorName="") {
      /* REPEAT */
      $repeat = $this->dom->createElement(Type::REPEAT);
      $repeat->appendChild($expression);
      if ($namedFactor) {
         $repeat->setAttribute('name', $factorName);
      }

      $repeat->setAttribute('min', $min_repeat);

      return $repeat;
   }


    /**
     * Parses an EBNF factor:
     * factor = identifier
     *        | tokenid
     *        | literal
     *        | "[" expression "]"
     *        | "(" expression ")"
     *        | "{" expression "}('+'|'*')" .
     *
     * @throws SyntaxtException
     * @return DOMElement
     */
    private function parseFactor() {
        $factor= null;
        $namedFactor= false;
        $factorName="";
        $peakToken= $this->scanner->peekToken();
 
        if ($factor == null and $this->scanner->currentToken()->isType(Token::IDENTIFIER)) {
            if ($this->assertToken($peakToken, Token::OPERATOR, '=')) {
                /* NAMED FACTOR */
                $factorName= $this->scanner->currentToken()->getValue();
                $this->scanner->nextToken(); /* Consumes identifier */
                $this->scanner->nextToken(); /* Consumes = operator */
                $namedFactor= true;
            }
        }

        if ($factor == null and $this->scanner->currentToken()->isType(Token::IDENTIFIER)) {
	    /* IDENTIFIER */
	    $factor = $this->dom->createElement(Type::IDENTIFIER);
	    $factor->setAttribute('value', $this->scanner->currentToken()->getValue());
	    $factor->setAttribute('position', $this->scanner->currentToken()->getPosition());
	    if ($namedFactor) {
		$factor->setAttribute('name', $factorName);
	    }
        } 
        
        if ($factor == null and $this->scanner->currentToken()->isType(Token::TOKENID)) {
            /* TOKENID */
            $factor = $this->dom->createElement(Type::TOKENID);
            $factor->setAttribute('value', $this->scanner->currentToken()->getValue());
            $factor->setAttribute('position', $this->scanner->currentToken()->getPosition());
            if ($namedFactor) {
                $factor->setAttribute('name', $factorName);
            }
        }

        if ($factor == null and $this->scanner->currentToken()->isType(Token::LITERAL)) {
            /* TERMINAL */
            $factor = $this->dom->createElement(Type::TERMINAL);
            $factor->setAttribute('value', $this->scanner->currentToken()->getValue(true));
            $factor->setAttribute('position', $this->scanner->currentToken()->getPosition());
            if ($namedFactor) {
                $factor->setAttribute('name', $factorName);
            }
        }

        if ($factor == null and $this->assertToken($this->scanner->currentToken(), Token::OPERATOR, '(')) {
            /* Parse inner element */
            $this->scanner->nextToken();
            $expression = $this->parseExpression();

            if (!$this->assertToken($this->scanner->currentToken(), Token::OPERATOR, ')')) {
                $this->raiseError("Group must end with ')'");
            } // end if

            /* Adding support to lists and options that uses parenthesis instead of its own delimiters */
            $afterGroup= $this->scanner->peekToken()->getValue();

            switch($afterGroup) {
            case '?':
               $this->scanner->nextToken();
               $factor= $this->create_factor_option($expression, $namedFactor, $factorName);
               break;
            case '+':
               $this->scanner->nextToken();
               $factor= $this->create_factor_repeat($expression, 1, $namedFactor, $factorName);
               break;
            case '*':
               $this->scanner->nextToken();
               $factor= $this->create_factor_repeat($expression, 0, $namedFactor, $factorName);
               break;
            default:
               $factor= $this->create_factor_group($expression, $namedFactor, $factorName);
            } // end switch

        } // end if

        if ($factor == null and $this->assertToken($this->scanner->currentToken(), Token::OPERATOR, '[')) {
            /* Parse inner element */
            $this->scanner->nextToken();
            $expression = $this->parseExpression();

            if (!$this->assertToken($this->scanner->currentToken(), Token::OPERATOR, ']')) {
                $this->raiseError("Option must end with ']'");
            } // end if

            $factor= $this->create_factor_option($expression, $namedFactor, $factorName);
        } // end if

        if ($factor == null and $this->assertToken($this->scanner->currentToken(), Token::OPERATOR, '{')) {
            /* Parse inner element */
            $this->scanner->nextToken();
            $expression = $this->parseExpression();

            if (!$this->assertToken($this->scanner->currentToken(), Token::OPERATOR, '}')) {
                $this->raiseError("Repeat must end with '}'");
            } // end if

            $this->scanner->nextToken();
            $tokenValue= $this->scanner->currentToken()->getValue();
            switch ($tokenValue) {
            case "*":
                $min_repeat= 0;
                break;
            case "+":
                $min_repeat= 1;
                break;
            default:
                $this->raiseError("Repeat must indicate cardinality with '*' or '+' (Found '$tokenValue')");
            } // end switch

            $factor= $this->create_factor_repeat($expression, $min_repeat, $namedFactor, $factorName);
        } // end if
        
        if ($factor == null) {
            $this->raiseError("Factor expected");
        } // end if
        
        return $factor;
    }

    /**
     * Parses an EBNF lex term:
     * lexterm = literal
     *
     * @throws SyntaxtException
     * @return DOMElement
     */
    private function parseLexterm() {
        $literal= null;

        if ($this->scanner->currentToken()->isType(Token::LITERAL)) {
            $literal = $this->dom->createElement(Type::TERMINAL);
        }

        if ($this->scanner->currentToken()->isType(Token::REGEXP)) {
            $literal = $this->dom->createElement(Type::REGEXP);
        }

        if ($this->scanner->currentToken()->isType(Token::USERDEF)) {
            $literal = $this->dom->createElement(Type::USERDEF);
        }

        if ($literal !== null) {
            $literal->setAttribute('value', $this->scanner->currentToken()->getValue(true));
            $literal->setAttribute('position', $this->scanner->currentToken()->getPosition());
            return $literal;
        } // endif

        $this->raiseError("Lex Term expected");
    }

    /**
     * Checks wheter a token is of a type and is equalt to a string literal or not.
     *
     * @param Token  $token Token to assert.
     * @param int    $type  Token type to assert against.
     * @param string $value Token value to assert against.
     *
     * @return bool
     */
    protected function assertToken(Token $token, $type, $value) {
        return $token->isType($type) && $token->isEqual($value);
    }

    /**
     * Checks wheter a token is of a type and is equalt to a array of string literasl or not.
     *
     * @param Token $token  Token to assert.
     * @param int   $type   type to assert against.
     * @param array $values Array of strings.
     *
     * @return bool
     */
    protected  function assertTokens(Token $token, $type, array $values) {
        foreach ($values as $value) {
            if ($this->assertToken($token, $type, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Helper to raise syntax errors.
     *
     * If no position is passed the one of the current token is used.
     *
     * @param string  $msg The error message.
     * @param Postion $pos The ptional position of the error.
     *
     * @return void
     */
    protected function raiseError($msg, Position $pos = null) {
        if (null === $pos) {
            $pos = $this->scanner->currentToken()->getPosition();
        }

        //~ throw new Exception("$pos: Syntax error: {$msg}.\n" . 
			    
        throw new Exception("$pos: Syntax error: {$msg}.". 
            "\n\tToken '{$this->scanner->currentToken()->getValue()}' found!".
            "\n\tCurrent rule: '{$this->scanner->getTokenAt($this->debugIndex)->getValue()}'."
            //. "\n\tProcessed tokens:\n\t" . $this->scanner->dumpTokensFrom($this->debugIndex)
            );
    }
}
