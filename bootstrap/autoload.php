<?php

define('APP_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Register The Composer Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader
| for our application. We just need to utilize it! We'll require it
| into the script here so that we do not have to worry about the
| loading of any our classes "manually". Feels great to relax.
|
*/

$autoloaders = [
    $GLOBALS['_composer_autoload_path'] ?? null,    // the project, when Composer runs the program
    __DIR__ . '/../../../autoload.php',             // installed as a dependency: vendor/ssaezba/<package>/bootstrap
    __DIR__ . '/../vendor/autoload.php',            // this package on its own
];
foreach ($autoloaders as $autoloader) {
    if ($autoloader !== null && file_exists($autoloader)) {
        require $autoloader;
        break;
    }
}
if (!class_exists(\Ssaezba\AppSupport\Console\Console::class)) {
    fwrite(STDERR, "error: Composer autoloader not found. Run 'composer install' first.\n");
    exit(1);
}

