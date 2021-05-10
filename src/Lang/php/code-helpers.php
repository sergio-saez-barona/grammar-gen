<?php

define("TAB", "    ");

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

function ident_to_varname($str) : string
{
    return lcfirst(snake_to_studly($str));
}

function ident_to_uc_member($str) : string
{
    return snake_to_studly($str);
}

function ident_to_type($str) : string
{
    return snake_to_studly($str);
}

function rule_to_string($str) : string
{
    return snake_to_studly($str);
}

function name_to_plural($name)
{
    if (substr($name, -1) == "y") {
        return substr($name, 0, -1) . "ies";
    } else {
        return $name . "s";
    }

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
