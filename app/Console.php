<?php
/*
 * test
 * @file: Condole.php
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 */

namespace Ssaezba\GrammarGen\App;

use Ssaezba\AppSupport\Console\Terminal;

class Console extends \Ssaezba\AppSupport\Console\Console
{
    public function showLogo()
    {
        Terminal::color(Terminal::Blue);
        // Font: Standard (figlet)
        echo <<<'EOT'

  __ _ _ __ __ _ _ __ ___  _ __ ___   __ _ _ __       __ _  ___ _ __
 / _` | '__/ _` | '_ ` _ \| '_ ` _ \ / _` | '__|____ / _` |/ _ \ '_ \
| (_| | | | (_| | | | | | | | | | | | (_| | | |_____| (_| |  __/ | | |
 \__, |_|  \__,_|_| |_| |_|_| |_| |_|\__,_|_|        \__, |\___|_| |_|
 |___/                                               |___/
EOT;
        Terminal::reset();
        echo "\n";

    }

}