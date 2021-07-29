<?php
/**
 * @file Scanner.php
 * 
 * @author Sergio Sáez <ssaez@iti.es>
 * @author Cyber-Physical Systems Group
 * @author Instituto Tecnológico de Informática
 */

namespace Example\Parser;

class Scanner extends \ItiCps\Input\Parser\ScannerBase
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

