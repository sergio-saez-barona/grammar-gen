<?php

return [
    'commands' => [
        "generate" => \Ssaezba\GrammarGen\App\Commands\GenerateCommand::class,
        "check" => \Ssaezba\GrammarGen\App\Commands\CheckCommand::class,
        "html" => \Ssaezba\GrammarGen\App\Commands\HtmlCommand::class,
        "markdown" => \Ssaezba\GrammarGen\App\Commands\MarkDownCommand::class,
        "dom" => \Ssaezba\GrammarGen\App\Commands\DomCommand::class,
    ]
];