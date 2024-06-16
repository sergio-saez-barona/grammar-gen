<?php

use ItiCps\IGrammar\Input\Type;

return [
    "php" => [
        "builder" => \ItiCps\IGrammar\Output\php\PhpBuilder::class,
    ],
    "Php" => [
        "builder" => \ItiCps\IGrammar\Output\Php\PhpBuilderCode::class,
        "grammar" => [
            Type::GRAMMAR => \ItiCps\IGrammar\Code\Php\PhpGrammar::class,
            Type::RULE => \ItiCps\IGrammar\Code\Php\PhpRule::class,
            Type::SEQUENCE => \ItiCps\IGrammar\Code\Php\PhpSequence::class,
            Type::CHOICE => \ItiCps\IGrammar\Code\Php\PhpChoice::class,
            Type::GROUP => \ItiCps\IGrammar\Code\Php\PhpGroup::class,
            Type::REPEAT => \ItiCps\IGrammar\Code\Php\PhpRepeat::class,
            Type::OPTION => \ItiCps\IGrammar\Code\Php\PhpOption::class,
            Type::IDENTIFIER => \ItiCps\IGrammar\Code\Php\PhpIdentifier::class,
            Type::KEYWORD => \ItiCps\IGrammar\Code\Php\PhpKeyword::class,
            Type::SYMBOL => \ItiCps\IGrammar\Code\Php\PhpSymbol::class,
            Type::TOKENID => \ItiCps\IGrammar\Code\Php\PhpToken::class,
            Type::TOKENDEF => \ItiCps\IGrammar\Code\Php\PhpTokenDefinition::class,
        ],
    ],
];