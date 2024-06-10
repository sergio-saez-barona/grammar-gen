<?php

use ItiCps\IGrammar\Input\Type;

return [
    "grammar" => [
        Type::SYNTAX => \ItiCps\IGrammar\Model\Syntax::class,
        Type::RULE => \ItiCps\IGrammar\Model\Rule::class,
        Type::SEQUENCE => \ItiCps\IGrammar\Model\Sequence::class,
        Type::CHOICE => \ItiCps\IGrammar\Model\Choice::class,
        Type::GROUP => \ItiCps\IGrammar\Model\Group::class,
        Type::REPEAT => \ItiCps\IGrammar\Model\Repeat::class,
        Type::OPTION => \ItiCps\IGrammar\Model\Option::class,
        Type::IDENTIFIER => \ItiCps\IGrammar\Model\Identifier::class,
        Type::TERMINAL => \ItiCps\IGrammar\Model\Terminal::class,
        Type::TOKENID => \ItiCps\IGrammar\Model\Token::class,
        Type::TOKENDEF => \ItiCps\IGrammar\Model\TokenDefinition::class,
    ],
];