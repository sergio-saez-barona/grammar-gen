<?php

// -*- mode: php -*-
//
// @file cdt-common.php
//
// @author Sergio Saez <ssaez@disca.upv.es>
// @author Department of Computer Engineering
// @author Universidad Politécnica de Valencia
//
// @brief
//   Librería de ayuda para la implementación de scripts basados en PHP
//
// @date 2011-02-18
//
// Time-stamp: <2014-06-24 12:25:12 (ssaez)>

//###############################################
// Definitions
//###############################################

$cdt_level_name = array("debug", "info", "warning", "error", "fatal");
$cdt_level_index = array_flip($cdt_level_name);

$cdt_info_level = 1;
$cdt_info_tab = 0;

/* Predefined values */
$cdt_predefined_values = array("true" => true,
    "false" => false,
    "yes" => true,
    "no" => false,
    "on" => true,
    "off" => false,
    "enabled" => true,
    "disabled" => false
);

//###############################################
// Info functions
//###############################################

if (!function_exists("fwrite_stderr")) {

    function fwrite_stderr($str)
    {
        fwrite(STDERR, $str);
    }

// end fwrite_stderr
} // endif

function cdt_print($level, $str)
{

    global $cdt_level_index, $cdt_info_level, $cdt_info_tab;

    if ($cdt_level_index[$level] >= $cdt_info_level) {
        $pref = strtoupper($level[0] . $level[0]);
        $tabstr = str_repeat("   ", $cdt_info_tab);
        fwrite_stderr("($pref) $tabstr$str\n");
    } // endif
}

function cdt_tab_inc()
{
    global $cdt_info_tab;

    $cdt_info_tab++;
}

function cdt_tab_dec()
{
    global $cdt_info_tab;

    if ($cdt_info_tab > 0)
        $cdt_info_tab--;
}

function cdt_debug($msg)
{
    cdt_print("debug", $msg);
}

function cdt_info($msg)
{
    cdt_print("info", $msg);
}

function cdt_warning($msg)
{
    cdt_print("warning", $msg);
}

function cdt_error($msg)
{
    cdt_print("error", $msg);
}

function cdt_fatal_error($msg)
{
    global $cdt_app;

    try {
        @ob_clean();
    } catch (Exception $e) {
        null;
    }
    cdt_print("fatal", "$cdt_app[cmd]: $msg");
    fwrite_stderr("\n");
    exit(1);
}

function cdt_show_header($appinfo)
{
    echo "$appinfo[cmd] (c) $appinfo[year] $appinfo[author]\n\n";
    echo "$appinfo[name]\n\n";
}

function cdt_show_info($appinfo)
{
    //    echo "Name:    $appinfo[name] ($appinfo[year])\n";
    echo "Version: $appinfo[version]\n";
    echo "Author:  $appinfo[author]\n";
    echo "Desc:    " . str_replace("\n", "\n         ", $appinfo["desc"]) . "\n\n";
}

function explode_opt_spec($opt)
{
    $value = array();

    $opt_s = rtrim($opt, "*+?!");
    if ($opt_s < $opt)
        $value[4] = $opt[strlen($opt) - 1];

    $value[0] = rtrim($opt_s, ":");
    if ($opt_s[strlen($opt_s) - 1] == ":") {
        $value[3] = substr($opt_s, strlen($value[0]));
    } /* endif */

    @ list($value[1], $value[2]) = explode("/", $value[0]);

    if (strlen($value[1]) == 0)
        unset($value[1]);

    return $value;
}

function cdt_show_help($appinfo, $optinfo, $extended_help = false)
{

    echo "USAGE:\n         $appinfo[cmd] [OPTIONS]";

    $keys_l = array_keys($optinfo);
    $required_l = array();
    foreach ($optinfo as $key => $option) {
        @ list($optstr, $short, $long, $param, $restric) = explode_opt_spec($option["spec"]);
        if ($option["required"]) {
            if (isset($short))
                echo " -$short";
            if (isset($short) and isset($long))
                echo "|";
            else
                echo " ";
            if (isset($long))
                echo "--$long ";

            if (isset($param))
                echo "<$option[parname]>";

            /* Removed  */
            $required_l[] = $key;
            unset($keys_l[array_search($key, $keys_l)]);
        } /* endif */
    } /* endfor */

    $optkeys_l = array_merge($required_l, $keys_l);
    echo "\n\nOPTIONS:\n";
    foreach ($optkeys_l as $key) {
        $option = $optinfo[$key];
        @ list($optstr, $short, $long, $param, $restric) = explode_opt_spec($option["spec"]);

        echo "\t";
        if (isset($short))
            echo "-$short";

        if (isset($short) and isset($long))
            echo " | ";

        if (isset($long))
            echo "--$long";

        if (isset($param))
            echo " <$option[parname]>";

        if ($option["required"])
            echo " [required]";
        echo "\n";

        $text = implode("\n\t    ", explode("\n", $option["desc"]));
        $text = wordwrap($text, 75, "\n\t    ");
        echo "\t    $text\n\n";
    } /* endfor */

    if ($extended_help) {
        if (isset($appinfo["info"])) {
            echo "INFO:\n\t" . str_replace("\n", "\n\t", $appinfo["info"]) . "\n\n";
        } /* endif */

        if (isset($appinfo["examples"])) {
            echo "EXAMPLES:\n\t" . str_replace("\n", "\n\t", $appinfo["info"]) . "\n\n";
        } /* endif */
    } /* endif */
}

function cdt_set_info_level($level)
{

    global $cdt_level_name, $cdt_info_level, $cdt_level_index;

    if (!in_array($level, $cdt_level_name)) {
        cdt_fatal_error("Invalid info level: $level");
    } /* endif */

    $old_level_name = $cdt_level_name[$cdt_info_level];

    $cdt_info_level = $cdt_level_index[$level];

    return $old_level_name;
}

//###############################################
// Toolbox functions
//###############################################

function cdt_ob_start()
{
    ob_start();
}

function cdt_ob_save($filename)
{
    file_put_contents($filename, ob_get_clean());
}

function cdt_to_array($data)
{
    if (is_array($data))
        return $data;
    else
        return array($data);
}

function get_array_value($vect, $key, $default = null)
{

    if (!isset($vect))
        return $default;

    if (isset($vect[$key])) {
        return $vect[$key];
    } else {
        return $default;
    } // endif
}

function cdt_date($format)
{
    return (new \DateTime("now", new \DateTimeZone('Europe/Madrid')))->format($format);
}

//###############################################
// Configuration functions
//###############################################

function cdt_load_config(&$cdt_vars, $filename, $required = true)
{

    global $cdt_predefined_values, $cdt_docs;

    if (!is_readable($filename)) {
        if ($required)
            cdt_fatal_error("Configuration files '$filename' does not exists or cannot be opened");
        else
            return;
    } /* endif */

    $v_key = "";
    $lines = file($filename, FILE_IGNORE_NEW_LINES);
    $n_line = 0;
    $comment = false;
    foreach ($lines as $var_def) {
        $n_line++;
        $var_def = trim($var_def);

        if ($var_def == "") {
            $comment = false; /* Empty lines removes doc comments */
            continue;
        }

        if ($var_def[0] == "#") {
            $comment = trim(substr($var_def, 1));
            continue;
        }

        if ($var_def[0] == "[") {
            $v_key = trim($var_def, "[] ");
            continue;
        } // endif

        $var = explode("=", $var_def, 2);
        if (count($var) != 2) {
            cdt_fatal_error("Invalid variable definition '$var_def' in config file '$filename:$n_line'");
        } // endif

        $v_value = trim($var[1]);
        if ($v_value[0] == '"') {
            $v_value = stripslashes(substr($v_value, 1, strlen($v_value) - 2));
        } elseif ($v_value[0] == "'") {
            $v_value = trim($v_value, "'");
        }

        $v_std = strtolower($v_value);
        if (array_key_exists($v_std, $cdt_predefined_values)) {
            $v_value = $cdt_predefined_values[$v_std];
        } /* endif */

        $varname = trim($var[0]);
        if ($v_key) {
            $retval = preg_match("/([A-Za-z].*?)\[(.*?)\]/", $varname, $match);
            if ($retval == 0) {
                $retval = preg_match("/([A-Za-z].*?)\.(.*)/", $varname, $match);
            } // endif

            if ($retval == 0) {
                $cdt_vars[$v_key][$varname] = $v_value;
                if ($comment)
                    $cdt_docs[$v_key][$varname] = $comment;
            } else {
                $varname = trim($match[1]);
                $varkey = trim($match[2]);
                if ($varkey == "") {
                    $cdt_vars[$v_key][$varname][] = $v_value;
                    if ($comment)
                        $cdt_docs[$v_key][$varname][] = $comment;
                } else {
                    $cdt_vars[$v_key][$varname][$varkey] = $v_value;
                    if ($comment)
                        $cdt_docs[$v_key][$varname][$varkey] = $comment;
                } /* endif */
            } /* endif */
        } else {
            $cdt_vars[$varname] = $v_value;
            if ($comment)
                $cdt_docs[$varname] = $comment;
        } // endif

        if ($comment)
            $comment = false;
    } // endfor
}

function cdt_load_defs(&$cdt_vars, $defs)
{

    global $cdt_predefined_values;

    foreach ($defs as $var_def) {
        $var = explode("=", $var_def, 2);
        if (count($var) != 2) {
            cdt_fatal_error("Invalid variable definition: -D $var_def");
        } // endif
        $varname = str_replace("_", "-", explode(".", $var[0], 2));

        $varvalue = trim(trim($var[1]), '"');
        $var_std = strtolower($varvalue);
        if (array_key_exists($var_std, $cdt_predefined_values)) {
            $varvalue = $cdt_predefined_values[$var_std];
        } /* endif */

        if (count($varname) == 1) {
            $cdt_vars[$varname[0]] = $varvalue;
        } else {
            if (isset($cdt_vars[$varname[0]]))
                $cdt_vars[$varname[0]] = cdt_to_array($cdt_vars[$varname[0]]);
            $cdt_vars[$varname[0]][$varname[1]] = $varvalue;
        }
    } // endforeach
}

function cdt_load_flags(&$cdt_vars, $flags)
{

    global $cdt_predefined_values;

    foreach ($flags as $var_def) {
        $var = explode("-", $var_def, 2);
        if (count($var) == 2 and $var[0] == "no") {
            $flagvalue = false;
            $flagname = strtolower($var[1]);
        } else {
            $flagvalue = true;
            $flagname = strtolower($var_def);
        } // endif

        $flagname = str_replace("_", "-", $flagname);

        if (isset($cdt_vars["flags"][$flagname]))
            $cdt_vars["flags"][$flagname] = $flagvalue;
        else
            cdt_fatal_error("Invalid flag '$flagname'. Use '--show-flags' to show available flags.");
    } // endforeach
}

//###############################################
// Parse options definitions
//###############################################

/* Default options */
$cdt_default_options = array();

$cdt_default_options["input"] = array("spec" => "i/input:!",
    "desc" => "Input file",
    "parname" => "filename",
    "varname" => "cdt_input",
    "handler" => "cdt_parse_input",
    "use_include_path" => false,
    "mandatory" => "An input file must be supplied. See option '-i/--input'");

$cdt_default_options["output"] = array("spec" => "o/output:!",
    "desc" => "Output file",
    "parname" => "filename",
    "varname" => "cdt_output",
    "handler" => "cdt_parse_output",
    "mandatory" => "An output file must be supplied. See option '-o/--output'");

$cdt_default_options["include"] = array("spec" => "I/include:*",
    "desc" => "Add a given directory into the include path.\n" .
        "Multiple include paths are allowed.",
    "parname" => "directory",
    "handler" => "cdt_parse_include");

$cdt_default_options["config"] = array("spec" => "C/config:*",
    "desc" => "Configuration file with local variable definitions.\n" .
        "Multiple configuration files are allowed.",
    "parname" => "filename",
    "handler" => "cdt_parse_configs");

$cdt_default_options["def"] = array("spec" => "D/def:*",
    "desc" => "Inline local variable definition.\n" .
        "It overwrites config file definitions.",
    "parname" => "var=value",
    "handler" => "cdt_parse_defs");

$cdt_default_options["show-defs"] = array("spec" => "/show-defs?",
    "desc" => "Show current variable definitions and exits.",
    "handler" => "cdt_show_defs");

$cdt_default_options["flag"] = array("spec" => "F/flag:*",
    "desc" => "Allow to enable/disable a program flag.\n" .
        "It overwrites config file definitions.",
    "parname" => "[no-]flagname",
    "handler" => "cdt_parse_flags");

$cdt_default_options["show-flags"] = array("spec" => "/show-flags?",
    "desc" => "Show current flag values and exits.",
    "handler" => "cdt_show_flags");

$cdt_default_options["verbose"] = array("spec" => "v/verbose:?",
    "desc" => "Set verbose level: " .
        implode(", ", array_slice($cdt_level_name, 0, -1)) .
        ". Default: $cdt_level_name[$cdt_info_level].",
    "parname" => "level",
    "handler" => "cdt_parse_verbose");

$cdt_default_options["help"] = array("spec" => "h/help?",
    "desc" => "Shows app info and this help information and exits.",
    "handler" => "cdt_parse_help");

$cdt_default_options["version"] = array("spec" => "/version?",
    "desc" => "Shows app info and exits.",
    "handler" => "cdt_parse_version");

$cdt_default_options["info"] = array("spec" => "/info?",
    "desc" => "Shows app info and extended help and exits.",
    "handler" => "cdt_parse_info");

// ------------------
// Default parsers
// ------------------
function cdt_parse_input($key, $value, $appinfo, $spec)
{

    global $equiv_d;

    $varname = get_array_value($spec, "varname", $equiv_d[$key] . "_file");
    $GLOBALS[$varname] = $value;

    if (!is_array($value)) {
        $value = array($value);
    } /* endif */

    $use_include_path = get_array_value($spec, "use_include_path", false);

    foreach ($value as $filename) {
        $pathname = $filename;
        if ($use_include_path) {
            $pathname = stream_resolve_include_path($filename);
        }

        if (!is_readable($pathname)) {
            $filedesc = get_array_value($spec, "filedesc", "Input file");
            cdt_fatal_error("$filedesc '$filename' cannot be opened.");
        } /* endif */
    } /* endfor */
}

function cdt_parse_output($key, $value, $appinfo, $spec)
{

    global $equiv_d;

    $varname = get_array_value($spec, "varname", $equiv_d[$key] . "_file");
    $GLOBALS[$varname] = $value;

    $basedir = dirname($value);
    if (!is_dir($basedir)) {
        $filedesc = get_array_value($spec, "filedesc", "Output file");
        cdt_fatal_error("$filedesc '$value' cannot be created, '$basedir' is not a valid directory.");
    } /* endif */
}

function cdt_parse_include($key, $value, $appinfo, $spec)
{

    global $equiv_d;

    foreach ($value as $i_dir) {
        if (!is_dir($i_dir)) {
            $filedesc = get_array_value($spec, "filedesc", "Include path");
            cdt_fatal_error("$filedesc '$i_dir' is not a valid directory.");
        } /* endif */
    } /* endfor */

    set_include_path(get_include_path() . PATH_SEPARATOR . join(PATH_SEPARATOR, $value));
}

function cdt_parse_help($key, $value, $appinfo)
{
    cdt_show_header($appinfo);
    cdt_show_help($appinfo, $value);
    exit;
}

function cdt_parse_version($key, $value, $appinfo)
{
    cdt_show_header($appinfo);
    cdt_show_info($appinfo);
    exit;
}

function cdt_parse_info($key, $value, $appinfo)
{
    cdt_show_header($appinfo);
    cdt_show_info($appinfo);
    cdt_show_help($appinfo, $value, true);
    exit;
}

function cdt_parse_verbose($key, $value)
{
    cdt_set_info_level($value);
}

function cdt_parse_configs($key, $value)
{

    global $cdt_vars;

    foreach ($value as $f_config) {
        cdt_load_config($cdt_vars, $f_config);
    } // endfor
}

function cdt_parse_defs($key, $value)
{

    global $cdt_vars;

    cdt_load_defs($cdt_vars, $value);
}

function cdt_show_defs($key, $value, $appinfo)
{
    global $cdt_vars, $cdt_docs;

    cdt_show_header($appinfo);

    if (count($cdt_vars) == 0) {
        echo "There are no definitions.\n";
        exit;
    }

    echo "Current variable definitions:\n";
    foreach ($cdt_vars as $varname => $varvalue) {
        $comment = "";
        if ($varname == "flags")
            continue;
        if (is_array($varvalue)) {
            echo "  [$varname]\n";
            foreach ($varvalue as $key => $value) {
                if (isset($cdt_docs[$varname][$key]))
                    $comment = " /* " . $cdt_docs[$varname][$key] . " */";
                $length = 23 - strlen($key);
                echo "      " . $key . str_repeat(" ", ($length > 0) ? $length : 0);
                echo " = $value{$comment}\n";
            } // endfor
        } else {
            if (isset($cdt_docs[$varname]))
                $comment = " /* " . $cdt_docs[$varname] . " */";
            $length = 27 - strlen($varname);
            echo "  " . $varname . str_repeat(" ", ($length > 0) ? $length : 0);
            echo " = $varvalue{$comment}\n";
        } // endif
    } // endfor

    echo "\n";

    exit;
}

function cdt_parse_flags($key, $value)
{

    global $cdt_vars;

    cdt_load_flags($cdt_vars, $value);
}

function cdt_show_flags($key, $value, $appinfo)
{
    global $cdt_vars, $cdt_docs;

    cdt_show_header($appinfo);

    if (count($cdt_vars) == 0 || !isset($cdt_vars["flags"])) {
        echo "There are no flag definitions.\n";
        exit;
    }

    echo "Current flag definitions:\n";
    foreach ($cdt_vars["flags"] as $varname => $varvalue) {
        if (isset($cdt_docs["flags"][$varname]))
            $comment = "   /* " . $cdt_docs["flags"][$varname] . " */";

        echo "  " . $varname . str_repeat(" ", 28 - strlen($varname));
        echo " = " . (($varvalue) ? "yes" : "no ") . "{$comment}\n";
    } // endfor

    echo "\n";

    exit;
}

function cdt_parse_option_and_set_var($key, $value, $appinfo, $spec)
{

    global $equiv_d;

    $varname = get_array_value($spec, "varname", $equiv_d[$key]);

    if ($spec["flag"]) {
        $GLOBALS[$varname] = true;
    } else {
        $GLOBALS[$varname] = $value;
    } /* endif */
}

function cdt_parse_option_in_array_and_set_var($key, $value, $appinfo, $spec)
{

    global $equiv_d;

    $varname = get_array_value($spec, "varname", $equiv_d[$key]);

    if (in_array($value, $spec["values"])) {
        $GLOBALS[$varname] = ($spec["flag"]) ? true : $value;
    } else {
        cdt_fatal_error("Value '$value' is not valid for parameter '-$key/--$equiv_d[$key]'. Possible values: " .
            implode(", ", $spec["values"]) . ".");
    } /* endif */
}

function cdt_get_default_options($optlist)
{

    global $cdt_default_options;

    if (!is_string($optlist))
        cdt_fatal_error("Option list is expected to be a string");

    if ($optlist == "all")
        return $cdt_default_options;

    $opt_l = explode(",", $optlist);

    $options_d = array();

    foreach ($opt_l as $optname) {
        if (isset($cdt_default_options[$optname]))
            $options_d[$optname] = $cdt_default_options[$optname];
    } /* endfor */

    return $options_d;
}

/* MAIN parse functions */

function cdt_parse_options($appinfo, $options_d)
{

    global $equiv_d;

    $prioritary_l = array("help", "version", "info",
        "def", "show-defs", "flag", "show-flags");

    $short_s = "";
    $long_l = array();
    $equiv_d = array();

    ksort($options_d);

    foreach ($options_d as $optname => $optdef) {
        /* Option string */
        unset($short);
        unset($long);
        unset($key);

        @ list($optstr, $short, $long, $param, $restrict) = explode_opt_spec($optdef["spec"]);

        /* Equivalent options */
        if (isset($short)) {
            $short_s .= "$short$param";
            $options_d[$optname]["short"] = $short;
            $equiv_d[$short] = $optname;
        } /* endif */

        if (isset($long)) {
            $long_l[] = "$long$param";
            $options_d[$optname]["long"] = $long;
            $equiv_d[$long] = $optname;
        } /* endif */

        if ($param == ":") {
            $options_d[$optname]["flag"] = false;
        } else {
            $options_d[$optname]["flag"] = true; /* If does not receive a parameter then it is a flag */
        } /* endif */

        switch ($restrict) {
            case "*":
                $options_d[$optname]["required"] = false;
                $options_d[$optname]["multiple"] = true;
                break;
            case "+":
                $options_d[$optname]["required"] = true;
                $options_d[$optname]["multiple"] = true;
                break;
            case "?":
                $options_d[$optname]["required"] = false;
                $options_d[$optname]["multiple"] = false;
                break;
            case "!":
                $options_d[$optname]["required"] = true;
                $options_d[$optname]["multiple"] = false;
                break;
            default:
                print_r($options_d);
                cdt_fatal_error("Unknown or missed cardinality in option '$optname' ($optdef[spec])");
        } /* endswitch */

        if (!isset($optdef["handler"]) or !function_exists($optdef["handler"]))
            cdt_fatal_error("Missed or undefined handler function for option '$optname'");
    } /* endfor */

    /* Parse options */
    $cmd_options = getopt($short_s, $long_l);

    /* Prioritary options */
    foreach ($prioritary_l as $optname) {
        if (!isset($options_d[$optname]))
            continue;

        $opt = $options_d[$optname];
        if (isset($opt["short"]) and array_key_exists($opt["short"], $cmd_options))
            $optvalue = $cmd_options[$opt["short"]];
        elseif (isset($opt["long"]) and array_key_exists($opt["long"], $cmd_options))
            $optvalue = $cmd_options[$opt["long"]];
        else
            continue;

        if ($optvalue === false)
            $optvalue = $options_d; /* Se utiliza para el help */

        if ($options_d[$optname]["multiple"])
            $optvalue = cdt_to_array($optvalue);

        $options_d[$optname]["handler"]($opt, $optvalue, $appinfo, $options_d[$optname]);
    } /* endfor */

    /* Check mandatory parts */
    foreach ($options_d as $optname => $opt) {
        if (!$opt["required"])
            continue;

        if ((isset($opt["short"]) and array_key_exists($opt["short"], $cmd_options)) or (isset($opt["long"]) and array_key_exists($opt["long"], $cmd_options)))
            continue;

        cdt_show_help($appinfo, $options_d);
        if (isset($options_d[$optname]["mandatory"]))
            cdt_fatal_error($options_d[$optname]["mandatory"]);
        else
            cdt_fatal_error("Mandatory option $optname is missed!");
    } /* endfor */

    /* Check unique parts */
    foreach ($cmd_options as $opt => $value) {
        $optname = $equiv_d[$opt];
        if (!$options_d[$optname]["multiple"] and is_array($value)) {
            cdt_show_help($appinfo, $options_d);
            cdt_fatal_error("Only one $optname option is allowed!");
        } /* endif */
    } /* endfor */

    /* Process options */
    foreach ($cmd_options as $opt => $optvalue) {
        $optname = $equiv_d[$opt];
        if ($options_d[$optname]["multiple"])
            $optvalue = cdt_to_array($optvalue);

        $options_d[$optname]["handler"]($opt, $optvalue, $appinfo, $options_d[$optname]);
    } /* endfor */
}

function cdt_add_command(&$cmdlist, $name, $info, $options)
{

    $cmdlist[$name] = array("name" => $name,
        "info" => $info,
        "options" => $options);
}
