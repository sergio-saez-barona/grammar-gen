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
    ______________   ______                                             ______            __
   /  _/_  __/  _/  / ____/________ _____ ___  ____ ___  ____ ______   /_  __/___  ____  / /
   / /  / /  / /   / / __/ ___/ __ `/ __ `__ \/ __ `__ \/ __ `/ ___/    / / / __ \/ __ \/ / 
 _/ /  / / _/ /   / /_/ / /  / /_/ / / / / / / / / / / / /_/ / /       / / / /_/ / /_/ / /  
/___/ /_/ /___/   \____/_/   \__,_/_/ /_/ /_/_/ /_/ /_/\__,_/_/       /_/  \____/\____/_/   
EOT;
        Terminal::reset();
        echo "\n";

    }

}