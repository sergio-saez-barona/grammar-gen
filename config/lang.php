<?php

use Ssaezba\GrammarGen\Input\Type;

return [
    "php" => [
        "builder" => \Ssaezba\GrammarGen\Output\Php\PhpBuilderCode::class,
        "grammar" => [
            Type::GRAMMAR => \Ssaezba\GrammarGen\Code\Php\PhpGrammar::class,
            Type::RULE => \Ssaezba\GrammarGen\Code\Php\PhpRule::class,
            Type::SEQUENCE => \Ssaezba\GrammarGen\Code\Php\PhpSequence::class,
            Type::CHOICE => \Ssaezba\GrammarGen\Code\Php\PhpChoice::class,
            Type::GROUP => \Ssaezba\GrammarGen\Code\Php\PhpGroup::class,
            Type::REPEAT => \Ssaezba\GrammarGen\Code\Php\PhpRepeat::class,
            Type::OPTION => \Ssaezba\GrammarGen\Code\Php\PhpOption::class,
            Type::IDENTIFIER => \Ssaezba\GrammarGen\Code\Php\PhpIdentifier::class,
            Type::KEYWORD => \Ssaezba\GrammarGen\Code\Php\PhpKeyword::class,
            Type::SYMBOL => \Ssaezba\GrammarGen\Code\Php\PhpSymbol::class,
            Type::TOKENID => \Ssaezba\GrammarGen\Code\Php\PhpToken::class,
            Type::TOKENDEF => \Ssaezba\GrammarGen\Code\Php\PhpTokenDefinition::class,
        ],
    ],
];