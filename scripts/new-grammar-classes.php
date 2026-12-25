#! /usr/bin/php
<?php

include __DIR__ . "/../src/Output/php/code-helpers.php";

const SRC = "src/";
const ROOT_NS = "Ssaezba\\GrammarGen\\";
const CONTRACTS_NS = "Ssaezba\\GrammarGen\\Contracts\\";

$elements = [
    "Grammar", "Rule", "Sequence", "Choice", "Group", "Repeat", "Option",
    "Identifier", "Keyword", "Symbol", "Token", "TokenDefinition",
];

function dump(string $text, bool $newline = true)
{
    echo $text;
    if ($newline) echo "\n";
}

function newline()
{
    echo "\n";
}

if ($argc < 4) {
    echo "Usage:\n";
    echo "\t" . basename($argv[0]) . " <new-namespace> <prev-namespace> <prefix> [<old-prefix>] [<interface>]\n";
    echo "\n";
    die ("Stopped!\n\n");
}

$dst_ns = $argv[1];
$src_ns = $argv[2];
$prefix = $argv[3];
$old_prefix = ($argc >= 5) ? $argv[4] : "";
$interface = ($argc >= 6) ? $argv[5] : "";

if (!is_dir("src")) {
    echo "Directory 'src/' not found!\n";
    die ("You are not in the proper directory\n\n");
}

$target = SRC . $dst_ns;
$newNamespace = ROOT_NS . str_replace("/", "\\", $dst_ns);
$orgNamespace = ROOT_NS . str_replace("/", "\\", $src_ns);
$implements = "";
if ($interface) {
    $implements = " implements {$interface}Interface";
}

if (is_dir($target)) {
    echo "Target directory '$target' already exist!\n";
    exit(1);
}

mkdir($target, 0755, true);

foreach ($elements as $element) {
    $filename = "$target/{$prefix}{$element}.php";
    ob_start();
    dump('<?php');
    newline();

    dump_php("namespace {$newNamespace};");
    newline();

    dump_php("use {$orgNamespace}\\{$old_prefix}{$element};");
    if ($interface) {
        dump_php("use " . CONTRACTS_NS . "{$interface}Interface;");
    }
    newline();

    dump_php("class {$prefix}{$element} extends {$old_prefix}{$element}$implements");
    dump_php("{");
    newline();

    dump_php("function __construct() {");
    dump_php("parent::__construct();");
    dump_php("}");
    newline();

    dump_php("}");

    file_put_contents($filename, ob_get_clean());
}