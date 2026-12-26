<?php
namespace Demo;

use Demo\Parser\Scanner;

class ConfigScanner extends Scanner
{
    protected function init(): void
    {
        // Comments in the parsed files (the defaults are the ANSI C ones)
        $this->setLineComment("#");
    }
}
