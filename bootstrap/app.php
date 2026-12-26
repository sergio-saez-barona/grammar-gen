<?php

/**
 * @return \Ssaezba\AppSupport\Console\Console
 */

use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Psr\Log\LogLevel;

/**
 *--------------------------------------------------------------------------
 * Create The Application
 *--------------------------------------------------------------------------
 *
 * The first thing we will do is create a new application instance.
 *
 */

$app = new \Ssaezba\GrammarGen\App\Console(
    realpath(__DIR__ . '/../')
);

/**
 * Set up the default command for the console, if any
 */

// $app->setDefaultCommand("default");

/**
 * Establish the default log level
 */

Log::setLevel(Config::get("app.log_level", LogLevel::DEBUG));

/**
 *--------------------------------------------------------------------------
 * Bind Important Interfaces
 *--------------------------------------------------------------------------
 *
 * Next, we need to bind some important interfaces into the container so
 * we will be able to resolve them when needed.
 *
 */


/**
 *--------------------------------------------------------------------------
 * Return The Application
 *--------------------------------------------------------------------------
 *
 * This script returns the application instance. The instance is given to
 * the calling script so we can separate the building of the instances
 * from the actual running of the application.
 *
 */

return $app;
