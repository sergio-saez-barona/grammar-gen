
<h2>EBNF Grammar configuration page</h2>

<h3>Configuration data</h3>
<form action="/config/refresh">
<table width="100%">
   <tr>
      <td>
         <label for="grammar">Grammar&nbsp;file</label>
      </td>
      <td>
         <input name="grammar" type="text" size="90" title="Path of the file containing the EBNF grammar" <?php echo isset($_SESSION["input-file"]) ? "value='${_SESSION['input-file']}'" : "" ?>>
      </td>
   </tr>
   <tr>
      <td id="buttons" colspan="2">
         <input id="config-refresh" type="submit" value="Refresh">
      </td>
   </tr>
</table>
</form>

<h3>Grammar info</h3>
<div id="config-info"><p>None</p></div>
