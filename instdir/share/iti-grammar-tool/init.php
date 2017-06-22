<?php

error_reporting(E_ALL);

set_include_path(get_include_path() . PATH_SEPARATOR . __DIR__ . '/lib');

foreach (glob(__DIR__ . "/lib/*", GLOB_ONLYDIR) as $libdir) {
    /* Adding code subdirectories */
    set_include_path(get_include_path() . PATH_SEPARATOR . $libdir);
} //endfor

function cdt_default_autoloader($class) {
    include str_replace("\\", "/", $class) . '.php';
}

spl_autoload_register('cdt_default_autoloader');

use ebnf\Scanner;
use ebnf\Parser;
use ebnf\Renderer;
use dom\ConvertGrammar;
use dom\SimplifyGrammar;
use dom\SourceGrammar;
use dom\FilterGrammar;
use dom\ExpandGrammar;
use dom\CheckGrammar;
use dom\HtmlGrammar;
use dom\SVGGrammar;

//########################################
// Main matter
//########################################
// Load terminal names

cdt_load_config($TERMINALS, "$instdir/terminals.ini");

// Builds the internal data model from input file

/* Read input file */
$input = file_get_contents($cdt_input);

if (false === $input || empty($input)) {
    cdt_fatal_error("Can't read content from EBNF file '{$cdt_input}'!\n");
} /* endif */

/* Parse EBNF grammar */
$scanner = new Scanner($input, $cdt_input);
$parser = new Parser($scanner);
try {
    $dom = $parser->parse();
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
    exit;
}

$checker = null;

/* Apply grammar filters */
foreach ($filters as $filter) {
    switch ($filter) {
        case "check":
            cdt_info("Checking grammar ...");
            $checker = new CheckGrammar($dom);
            $report = $checker->getReport();
            fwrite(STDERR, $checker->buildTextReport($report));
            break;
        case "discard":
            /* Select only the reachable part of the grammar */
            cdt_info("Selecting reachable part of the grammar ...");
            $grammarFilter = new FilterGrammar($dom);
            $dom = $grammarFilter->convert(false);
            break;
        case "convert":
            cdt_info("Converting input grammar to a BNF grammar ...");
            $grammarFilter = new ConvertGrammar($dom);
            $dom = $grammarFilter->convert();
            break;
        case "expand":
            cdt_info("Expanding the non-terminal symbols ...");
            $grammarFilter = new ExpandGrammar($dom);
            $dom = $grammarFilter->convert();
            break;
        case "inline":
            cdt_info("Inlining single factor rules ...");
            $grammarFilter = new SimplifyGrammar($dom);
            $dom = $grammarFilter->convert();
            break;
        default:
            cdt_fatal_error("Filter '$filter' not implemented!\n");
    }
}

// Process the main script module
switch ($format) {
    case "code":
        // Add language profile include path
        $profile_path = "$instdir/lang/$lang";
        if (!file_exists($profile_path) or ! is_dir($profile_path)) {
            cdt_fatal_error("Specified language profile '$lang' is not jet implemented!!");
        } else {
            cdt_info("Using language profile '$lang'");
        } // emdif

        set_include_path(get_include_path() . PATH_SEPARATOR . $profile_path);

        // Clean up
        unset($profile_path);

        include "main.php";  /* It is located in the language directory */
        break;
    case "dom":
        $dom->formatOutput = true;
        file_put_contents($cdt_output, $dom->saveXML());
        break;
    case "grammar":
        $source = new SourceGrammar($dom);
        file_put_contents($cdt_output, $source->convert());
        break;
    case "html":
        $html = new HtmlGrammar($dom);
        file_put_contents($cdt_output, $html->convert());
        break;
    case "svg":
        $svg = new SVGGrammar();
        file_put_contents($cdt_output, $svg->render($dom->firstChild, "syntax", false));
        break;
    case "png":
    case "jpg":
    case "gif":
        $renderer = new Renderer($format, $cdt_output, $dom);
        $renderer->save();
        break;
    case "undef-rules":
        if ($checker !== null) {
            file_put_contents($cdt_output, $checker->getUndefinedRulesGrammar($report));
        } else {
            fwrite(STDERR, "You cannot obtain the list of undefined identifiers without applying a grammar check.");
            exit;
        } // endif
        break;
    default:
        fwrite(STDERR, "Unsupported format '$format'");
        exit;
} /* end switch */
?>
