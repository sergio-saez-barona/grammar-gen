<?php
/**
 * @file Scanner.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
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

