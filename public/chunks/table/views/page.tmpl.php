<?php
$t->open_table(".rules");

$t->open_tr();
$t->compact_td("#", ".name", array("rowspan" => 2));
$t->compact_td("Rule name", ".name", array("rowspan" => 2, "width" => "50%"));
$t->compact_td("Identifiers", ".name", array("colspan" => 2));
$t->compact_td("Lexemes", ".name", array("colspan" => 2));
$t->compact_td("Used by", ".name", array("rowspan" => 2));
$t->compact_td("Defined at", ".name", array("rowspan" => 2));
$t->close_tr();

$t->open_tr();
$t->compact_td("Used", ".name");
$t->compact_td("Undefined", ".name");
$t->compact_td("Used", ".name");
$t->compact_td("Undefined", ".name");
$t->close_tr();

$count= 0;
foreach($this->rules as $rulename => $info) {
   $count ++;
   $t->open_tr();
   $t->compact_td($count);
   $t->open_td();
   $t->compact_a($rulename, array("class" => "rulelink", "href" => "#rule-$rulename"));
   $t->close_td();
   $t->compact_td(isset($info["identifiers"]) ? count($info["identifiers"]) : "-");
   $t->compact_td(isset($info["undefined-identifiers"]) ? count($info["undefined-identifiers"]) : "-");
   $t->compact_td(isset($info["tokenids"]) ? count($info["tokenids"]) : "-");
   $t->compact_td(isset($info["undefined-tokenids"]) ? count($info["undefined-tokenids"]) : "-");
   $t->compact_td(isset($info["used-by"]) ? count($info["used-by"]) : "-");
   $t->compact_td(isset($info["position"]) ? $info["position"] : "-", array("style" => "text-align: left"));
   $t->close_tr();
}

$t->close_table();
?>
