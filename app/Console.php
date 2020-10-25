<?php
/*
 * test
 * @file: Condole.php
 * @author: ssaez
 */

namespace App;

use ItiCps\Console\Terminal;

class Console extends \ItiCps\Console\Console
{
    public function showLogo()
    {
        Terminal::color(Terminal::Blue);
        // Font: Slant, URL: https://www.ascii-art-generator.org/
        echo <<<EOT
YOUR LOGO Here
EOT;
        Terminal::reset();
        echo "\n";

    }

}