<?php
/**
 * @file Scanner.php
 * 
 * @author Sergio Sáez <ssaez@iti.es>
 * @author Cyber-Physical Systems Group
 * @author Instituto Tecnológico de Informática
 */

namespace ItiCps\IGrammar\Input;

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

