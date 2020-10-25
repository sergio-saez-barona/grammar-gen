<?php
/**
 * Created by PhpStorm.
 * User: ssaez
 * Date: 27/09/19
 * Time: 10:12
 */

namespace App\Commands;


class AboutCommand extends \ItiCps\Console\Commands\AboutCommand
{
    public function execute()
    {
        $this->showLogoITI();

        parent::execute();
    }

    public function showLogoITI()
    {
        echo "\n";
        echo <<<EOT
\e[48;5;208m          \e[49m  \e[48;5;202m          \e[49m  \e[48;5;166m          \e[49m  
\e[48;5;208m    \e[107m  \e[48;5;208m    \e[49m  \e[48;5;202m    \e[107m  \e[48;5;202m    \e[49m  \e[48;5;166m    \e[107m  \e[48;5;166m    \e[49m  \e[48;5;59m  \e[49m  \e[48;5;59m      \e[49m  \e[48;5;59m  \e[49m  \e[38;5;59mI N V E S T I G A T E\e[39m
\e[48;5;208m    \e[107m  \e[48;5;208m    \e[49m  \e[48;5;202m  \e[107m      \e[48;5;202m  \e[49m  \e[48;5;166m    \e[107m  \e[48;5;166m    \e[49m  \e[48;5;59m  \e[49m    \e[48;5;59m  \e[49m    \e[48;5;59m  \e[49m  
\e[48;5;208m    \e[107m  \e[48;5;208m    \e[49m  \e[48;5;202m    \e[107m  \e[48;5;202m    \e[49m  \e[48;5;166m    \e[107m  \e[48;5;166m    \e[49m  \e[48;5;59m  \e[49m    \e[48;5;59m  \e[49m    \e[48;5;59m  \e[49m  \e[38;5;59mT O   I N N O V A T E\e[39m
\e[48;5;208m          \e[49m  \e[48;5;202m          \e[49m  \e[48;5;166m          \e[49m  
EOT;
        echo "\n\n";
    }


}