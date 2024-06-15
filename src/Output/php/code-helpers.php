<?php

const TAB = "    ";

$php_col = 0;

function php_inc_tab($inc = 1)
{
    global $php_col;

    $php_col += $inc;
}

function php_dec_tab($dec = 1)
{
    global $php_col;

    if ($php_col > $dec)
        $php_col -= $dec;
    else
        $php_col = 0;
}

//
// Indenta un trozo de código en C
//
function php_indent($str, $num)
{
    $tab = str_repeat(TAB, $num);
    $str = $tab . str_replace("\n", "\n$tab", $str);
    return rtrim($str, " ");
}

//
// Devuelve un código indentado en PHP
//
function php_code($code)
{
    global $php_col;

    $code = trim($code);

    if (strlen($code) > 0 and ($code[0] == '}' or $code[strlen($code) - 1] == ":")) {
        php_dec_tab();
    }

    $text = php_indent($code . "\n", $php_col);

    if (strlen($code) > 0 and ($code[strlen($code) - 1] == '{' or $code[strlen($code) - 1] == ":")) {
        php_inc_tab();
    }

    return $text;
}

function dump_php($code) {
    echo php_code($code);
}

function snake_to_studly($str): string
{
    $id = preg_replace("/([A-Z][a-z])/", " \\1", $str);
    $id = str_replace("-", " ", $id);
    $id = str_replace("_", " ", $id);
    $id = trim($id);
    $id = ucwords($id);
    $id = str_replace(" ", "", $id);

    return $id;
}

function ident_to_varname($str): string
{
    return "_" . lcfirst(snake_to_studly($str));
}

function ident_to_member($str): string
{
    return lcfirst(snake_to_studly($str));
}

function ident_to_uc_member($str): string
{
    return snake_to_studly($str);
}

function ident_to_type($str): string
{
    return snake_to_studly($str);
}

function rule_to_string($str): string
{
    return snake_to_studly($str);
}

function name_to_plural($string)
{
    // Copiado de https://gist.github.com/tbrianjones/ba0460cc1d55f357e00b

    static $plural = array(
        '/(quiz)$/i'               => "$1zes",
        '/^(ox)$/i'                => "$1en",
        '/([m|l])ouse$/i'          => "$1ice",
        '/(matr|vert|ind)ix|ex$/i' => "$1ices",
        '/(x|ch|ss|sh)$/i'         => "$1es",
        '/([^aeiouy]|qu)y$/i'      => "$1ies",
        '/(hive)$/i'               => "$1s",
        '/(?:([^f])fe|([lr])f)$/i' => "$1$2ves",
        '/(shea|lea|loa|thie)f$/i' => "$1ves",
        '/sis$/i'                  => "ses",
        '/([ti])um$/i'             => "$1a",
        '/(tomat|potat|ech|her|vet)o$/i'=> "$1oes",
        '/(bu)s$/i'                => "$1ses",
        '/(alias)$/i'              => "$1es",
        '/(octop)us$/i'            => "$1i",
        '/(ax|test)is$/i'          => "$1es",
        '/(us)$/i'                 => "$1es",
        '/s$/i'                    => "s",
        '/$/'                      => "s"
    );

    static $irregular = array(
        'move'   => 'moves',
        'foot'   => 'feet',
        'goose'  => 'geese',
        'sex'    => 'sexes',
        'child'  => 'children',
        'man'    => 'men',
        'woman'  => 'women',
        'tooth'  => 'teeth',
        'person' => 'people',
        'valve'  => 'valves'
    );

    static $uncountable = array(
        'sheep',
        'fish',
        'deer',
        'series',
        'species',
        'money',
        'rice',
        'information',
        'equipment'
    );

    // save some time in the case that singular and plural are the same
    if ( in_array( strtolower( $string ), $uncountable ) )
        return $string;

    // check for irregular singular forms, simplified
    if (isset($irregular[$string])) {
        return $irregular[$string];
    }

    // check for matches using regular expressions
    foreach ( $plural as $pattern => $result )
    {
        if ( preg_match( $pattern, $string ) )
            return preg_replace( $pattern, $result, $string );
    }

    return $string;
}

function php_comment($text, $indent = false, $oneline = false)
{

    global $php_col;

    if ($indent === false) {
        $indent = $php_col;
    } // endif

    $str = "";
    if (!$oneline) {
        $str .= "/**\n";
        $str .= " * " . wordwrap(str_replace("\n", "\n * ", $text), 80, "\n * ") . "\n";
        $str .= " */\n";
    } else {
        $str .= "/** $text */\n";
    }

    return php_indent($str, $indent);

} 
