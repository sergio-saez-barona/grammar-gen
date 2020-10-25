<?php 
// HEADER
$this->show("header");

// MENU
$t->open_div("#navbar");
$sections= array(
   "config" => "Configuration",
   "table" => "Table of Rules",
   "view" => "Grammar View",
   "output" => "Output Formats"
   );

$t->open_ul();
foreach($sections as $id => $text) {
   $t->open_li();
   $t->compact_a($text, array("id" => "tab-$id", "href" => "/$id"));
   $t->close_li();
}
$t->close_ul();
$t->close_div();

// MAIN CONTENTS
$t->open_div("#contents");
foreach($sections as $id => $text) {
   $t->compact_div("", array("id" => "section-$id", "class" => "section"));
}
$t->close_div();

// FOOTER
$this->show("footer"); 
?>
