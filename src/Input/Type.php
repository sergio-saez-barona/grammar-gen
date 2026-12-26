<?php

/**
 * @license MIT (see the LICENSE file of this package)
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\GrammarGen\Input;

/**
 * Represents the type of an EBNF node type.
 *
 * @version 1.2.0
 */
class Type {
    const CHOICE     = "choice";
    const IDENTIFIER = "identifier";
    const TOKENID    = "tokenid";
    const REPEAT     = "repeat";
    const OPTION     = "option";
    const GROUP      = "group";
    const RULE       = "rule";
    const TOKENDEF   = "tokendef";
    const SEQUENCE   = "sequence";
    const GRAMMAR    = "grammar";
    const TERMINAL   = "terminal";
    const KEYWORD    = "keyword";  // subtype of terminal
    const SYMBOL     = "symbol";   // subtype of terminal
    const REGEXP     = "regexp";
    const USERDEF    = "userdef";
    const NONE       = "none";

    /**
     * String representation.
     *
     * @var string
     */
    private $type;

    /**
     * Inititializes imutable object usualy with one of the class constants.
     *
     * @param string $type The string representation of ths type.
     */
    public function __construct($type) {
        $this->type = (string) $type;
    }

    /**
     * Returns string representation.
     *
     * @return string
     */
    public function __toString() {
        return $this->type;
    }

    /**
     * Compares with given string representation.
     *
     * @param string $type Usualy one of the class constants.
     *
     * @return bool
     */
    public function is($type) {
        return $this->type === (string) $type;
    }
}
