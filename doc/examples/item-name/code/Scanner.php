<?php
/**
 * @file Scanner.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Example\Parser;

class Scanner extends \Ssaezba\ParserSupport\ScannerBase
{
    use ScannerCode;


    protected $symbols = [',', '{', '}', ':', '->'];

    public function __construct()
    {
        parent::__construct($this->symbols);
    }

    protected function addExternalTokens()
    {
    }

}

