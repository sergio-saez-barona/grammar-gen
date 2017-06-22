<table class="report">
   <tr>
      <td>Filename:</td>
      <td><?= $this->grammar ?></td>
   </tr>
   <tr>
      <td>Last update:</td>
      <td><?= $this->timestamp ?></td>
   </tr>

<?php 
if (!$this->is_error_empty()) {
?>
   <tr>
      <td>Parsing messages:</td>
      <td></td>
   </tr>
   <tr>
      <td class="output" colspan="2">   
<?php
   foreach($this->error as $msg) {
      $prefix= strtoupper(key($msg)[0] . key($msg)[0]);
      $text = str_replace("\n\t", "<br>\n ($prefix):&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;", current($msg));
      echo " ($prefix): $text<br>\n";
   }
?>
      </td>
   </tr>
<?php 
} //endif 

if ($this->report !== null) {

   $t->open_tr();
   $t->compact_td("Checking messages:");
   $t->compact_td("");
   $t->close_tr();

   $t->open_tr();
   $t->compact_td($this->checker->buildHtmlReport($this->report), ".output", array("colspan" => 2));
   $t->close_tr();

} //endif 

?>

</table>
