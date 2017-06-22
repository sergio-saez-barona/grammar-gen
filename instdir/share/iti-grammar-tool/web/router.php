<?php

$runtimedir= getenv("XDG_RUNTIME_DIR");

$session_path= "$runtimedir/sessions";
if (!is_dir($session_path)) {
    mkdir ($session_path);
} // endif
session_save_path($session_path);
session_start();

//###############################################
// Contants
//###############################################

define("CONFIGFILE", "config.yml");
define("DEFAULTDIR", "/usr/local");

$envname= "iti";

//###############################################
// Set environment
//###############################################

$instdir= realpath(__DIR__ . "/..");
$instpath= realpath(__DIR__ . "/../../..");

$commondir= $instpath . "/lib/$envname/php/";

$home= getenv("HOME");

spl_autoload_register(function ($class) {
    $chunks= explode("\\", strtolower($class));
    if (count($chunks) == 1) return;
    
    $classname= array_pop($chunks);
    $nspath= implode("/", $chunks);
    $filename= __DIR__ . "/chunks/$nspath/control/$classname.class.php";
    if (file_exists($filename)) {
      include $filename;
    }
    
});
spl_autoload_register(function ($class) {
    $classname= strtolower($class);
    $filename= __DIR__ . "/chunks/$classname.class.php";
    if (file_exists($filename)) {
      include $filename;
    }
    
});

//###############################################
// Modules
//###############################################

set_include_path(get_include_path() 
	         . PATH_SEPARATOR . $commondir
	         . PATH_SEPARATOR . $instdir . "/lib"
	         . PATH_SEPARATOR . __DIR__ . "/chunks"
	         . PATH_SEPARATOR . $instdir);

// Overwrites cdt-common error printing
function fwrite_stderr($str) {
    trigger_error($str);	
} // end fwrite_stderr
	
require("cdt-common.php");

require "spyc.php";
require "tags.php";

//###############################################
// Functions
//###############################################

function process_controller_args($path) {
	 
   $uri= rtrim($_SERVER["REQUEST_URI"], "/");
   if ($uri == "") $uri= "/";

   $params= trim(substr($uri, strlen($path)), "/");
   if ($params == "") return array();
   
   return explode("/", $params);
   
} // end process_controller_args

function find_controller($PATHS, &$control, &$args) {
   
   global $VARS;
   
   $uri= rtrim($_SERVER["REQUEST_URI"], "/");
   if ($uri == "") $uri= "/";
   
   while (strlen($uri) > 0) {
	   if (isset($PATHS[$uri])) {
         $control= $PATHS[$uri];
         $VARS["URI"]= explode("/", trim($uri, "/"));
         $args= process_controller_args($uri);
	 
         return true;
      } // endif
      
      $uri= substr($uri, 0, strrpos($uri, "/"));
   } // endwhile

   return false;

} // end find_controller

//#####################
// Tool configuration
//#####################

$cdt_vars= array();

// Loading toolbox user environment
cdt_load_config($cdt_vars, "$home/.$envname/setup.env", false);
// Loading default definitions
cdt_load_config($cdt_vars, "$instdir/defaults.ini");

$VARS= $cdt_vars;
$VARS["instdir"]= $instdir;

if (isset($VARS["flags"]))
   $FLAGS= $VARS["flags"];
else
   $FLAGS= array();

unset($cdt_vars);

//#####################
// On-line tool configuration
//#####################

// Load config file
$CONFIG= spyc_load_file(__DIR__ . "/" . CONFIGFILE);

// Process configured paths
$PATHS= array();
foreach($CONFIG["paths"] as $pathitem) {
   if (isset($pathitem["path"]) and isset($pathitem["control"])) {
	 @ list($classpath, $methodname)= explode(".", $pathitem["control"]);
	 @ list($ns, $classname)= explode("/", $classpath);
	 if (!isset($methodname)) $methodname= "main";
	 if (!isset($classname)) die ("Config error on '$classpath'");
	 
	 $PATHS[$pathitem["path"]]= array("ns" => $ns,
					  "class" => $classname,
					  "method" => $methodname);
	 unset($ns);
	 unset($classname);
	 unset($methodname);
   }
}

if (isset($CONFIG["config"]))
	$VARS["config"]= $CONFIG["config"];
else 
	$VARS["config"]= array();

//#####################
// Process request URI and dispatch
//#####################

$control= [];
$args= [];
$retval= find_controller($PATHS, $control, $args);

if (!$retval)
   return false;

trigger_error("Access to '$_SERVER[REQUEST_URI]'");  

$t= new Tags(1);

$ctrlname= "$control[ns]\\$control[class]";

$ctrl= new $ctrlname($VARS);

$ctrl->{$control["method"]}($args);

return true;
