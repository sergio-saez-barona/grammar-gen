<?php

return [
    'commands' => [
        "about" => \App\Commands\AboutCommand::class,
        "code" => \App\Commands\CodeCommand::class,
        "generate" => \App\Commands\GenerateCommand::class,
        "check" => \App\Commands\CheckCommand::class,
        "html" => \App\Commands\HtmlCommand::class,
        "markdown" => \App\Commands\MarkDownCommand::class,
        "dom" => \App\Commands\DomCommand::class,
    ]
];