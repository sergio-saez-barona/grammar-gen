<?php
require __DIR__ . '/vendor/autoload.php';

use Demo\ConfigParser;
use Demo\Model\Level;
use Psr\Log\LogLevel;
use Ssaezba\AppSupport\Console\Console;
use Ssaezba\AppSupport\Support\Facades\Log;

// parser-support uses the facades of app-support (Log, Config): an application container is
// required. It reads config/console.php and config/app.php from the given base path.
new Console(__DIR__);
Log::setLevel(LogLevel::INFO);

$parser = new ConfigParser();
try {
    $parser->parseFile($argv[1]);
} catch (\Ssaezba\ParserSupport\ParseError $error) {
    // One line 'file:line:column: ...' per error
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
foreach ($parser->getConfig()->getSections() as $section) {
    echo "[{$section->getName()}] priority " . Level::toString($section->getPriority()) . "\n";
    foreach ($section->getEntries() as $entry) {
        echo "  {$entry->getKey()}" . ($entry->isRequired() ? " (required)" : "") . " = {$entry->getValue()}\n";
    }
}
