<?php

return [

    /**
     *--------------------------------------------------------------------------
     * Application Info
     *--------------------------------------------------------------------------
     *
     * These values are used when the application needs to show information
     * about itself.
     *
     */

    'info' => [
        // Name
        'name' => 'Grammar Gen',

        // Version
        'version' => '0.8.3',

        // Date
        'date' => '2026-12-31',

        // Short description
        'brief' => 'A tool to document and generate parser code from EBNF grammars.',

        // List authors
        'authors' => [
            "Sergio Sáez <ssaezba@upv.edu.es>",
            "Instituto Universitario Mixto Tecnológico de Informática",
            "Universitat Politècnica de València",
        ],
    ],

    /**
     *--------------------------------------------------------------------------
     * Logging Configuration
     *--------------------------------------------------------------------------
     *
     * Here you may configure the log settings for your application.
     *
     */

    'log_level' => \Psr\Log\LogLevel::INFO,

    /**
     *--------------------------------------------------------------------------
     * Singleton Class Aliases
     *--------------------------------------------------------------------------
     *
     * This array of class aliases will be registered when this application
     * is started. However, feel free to register as many as you wish as
     * the aliases are "lazy" loaded so they don't hinder performance.
     *
     * This aliases are registered as singletons.
     *
     */

    'singletons' => [
        \Ssaezba\GrammarGen\Contracts\ParserInterface::class => \Ssaezba\GrammarGen\Input\Parser::class,
    ],

    /**
     *--------------------------------------------------------------------------
     * Class Aliases
     *--------------------------------------------------------------------------
     *
     * This array of class aliases will be registered when this application
     * is started. However, feel free to register as many as you wish as
     * the aliases are "lazy" loaded so they don't hinder performance.
     *
     * This aliases are registered as not shared.
     *
     */

    'classes' => [
        \Ssaezba\GrammarGen\Contracts\SyntaxInterface::class => \Ssaezba\GrammarGen\Support\SyntaxFactory::class,
    ],

    /**
     *--------------------------------------------------------------------------
     * Interface Aliases
     *--------------------------------------------------------------------------
     *
     * This array of class aliases will be registered when this application
     * is started.
     *
     * This aliases are registered as aliases.
     * A real class must exist on singletons or classes arrays.
     *
     */

    'aliases' => [
        "parser" => \Ssaezba\GrammarGen\Contracts\ParserInterface::class,
    ],

    /**
     *--------------------------------------------------------------------------
     * Autoloaded Service Providers
     *--------------------------------------------------------------------------
     *
     * The service providers listed here will be automatically loaded on each
     * execution of your application. Feel free to add your own services to
     * this array to grant expanded functionality to your applications.
     *
     */

    'providers' => [
        \Ssaezba\PhpFastCode\Contracts\CodeInterface::class => \Ssaezba\PhpFastCode\CodeManager::class,
        "code.c" => \Ssaezba\PhpFastCode\C\CLangSupport::class,
        "code.php" => \Ssaezba\PhpFastCode\Php\PhpLangSupport::class,
    ],


];
