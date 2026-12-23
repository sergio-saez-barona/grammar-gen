<?php

use Ssaezba\Grammar\Input\Type;

return [
    "php" => [
        "builder" => \Ssaezba\Grammar\Output\Php\PhpBuilderCode::class,
        "grammar" => [
            Type::GRAMMAR => \Ssaezba\Grammar\Code\Php\PhpGrammar::class,
            Type::RULE => \Ssaezba\Grammar\Code\Php\PhpRule::class,
            Type::SEQUENCE => \Ssaezba\Grammar\Code\Php\PhpSequence::class,
            Type::CHOICE => \Ssaezba\Grammar\Code\Php\PhpChoice::class,
            Type::GROUP => \Ssaezba\Grammar\Code\Php\PhpGroup::class,
            Type::REPEAT => \Ssaezba\Grammar\Code\Php\PhpRepeat::class,
            Type::OPTION => \Ssaezba\Grammar\Code\Php\PhpOption::class,
            Type::IDENTIFIER => \Ssaezba\Grammar\Code\Php\PhpIdentifier::class,
            Type::KEYWORD => \Ssaezba\Grammar\Code\Php\PhpKeyword::class,
            Type::SYMBOL => \Ssaezba\Grammar\Code\Php\PhpSymbol::class,
            Type::TOKENID => \Ssaezba\Grammar\Code\Php\PhpToken::class,
            Type::TOKENDEF => \Ssaezba\Grammar\Code\Php\PhpTokenDefinition::class,
        ],
    ],
];