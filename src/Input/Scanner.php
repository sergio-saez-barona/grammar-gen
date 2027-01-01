<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Input;

class Scanner extends BaseScanner
{
    protected $symbols = ['::=', '.', '|', '=', '[', ']', '(', ')', '{', '}', '<', '>', '#', '&', '+', '*', '$', '!', '?'];

    public function __construct()
    {
        parent::__construct($this->symbols);

        // Set the type of line and block comments. Defaults to ANSI C 
        $this->setLineComment("--");
        $this->setBlockComment("(*", "*)");
    }

}

