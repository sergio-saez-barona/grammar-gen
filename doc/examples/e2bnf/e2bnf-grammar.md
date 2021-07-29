
# EBNF grammar railroad

[[_TOC_]]

## Rule definitions
<div id="rule-syntax" class="rule-box">

### syntax
   <div class="railroad">
      ![Rule syntax](images-e2bnf/syntax.svg "Rule syntax")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>syntax</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>{ <a href='#rule-rule'>rule</a> | <a href='#rule-token_def'>token_def</a> }+</code></td>
      </tr>
   </table>
</div>
<div id="rule-rule" class="rule-box">

### rule
   <div class="railroad">
      ![Rule rule](images-e2bnf/rule.svg "Rule rule")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>rule</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><a href='#tokendef-ident'>IDENT</a> [ <a href='#rule-rule_type'>rule_type</a> ] <span class='terminal'>'::='</span> <a href='#rule-expression'>expression</a> <span class='terminal'>'.'</span></code></td>
      </tr>
   </table>
</div>
<div id="rule-rule_type" class="rule-box">

### rule_type
   <div class="railroad">
      ![Rule rule_type](images-e2bnf/rule_type.svg "Rule rule_type")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>rule_type</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='terminal'>'&lt;'</span> [ <span class='terminal'>'$'</span> <span class='factor-name'>varname=</span><a href='#tokendef-ident'>IDENT</a> | <span class='terminal'>'&amp;'</span> | <span class='terminal'>'!'</span> ] [ <span class='factor-name'>type=</span><a href='#tokendef-ident'>IDENT</a> [ <span class='terminal'>'|'</span> [ <span class='factor-name'>alias=</span><a href='#tokendef-ident'>IDENT</a> ] ] [ <span class='terminal'>'='</span> <span class='factor-name'>default=</span><a href='#tokendef-ident'>IDENT</a> ] ] <span class='terminal'>'&gt;'</span></code></td>
      </tr>
   </table>
</div>
<div id="rule-expression" class="rule-box">

### expression
   <div class="railroad">
      ![Rule expression](images-e2bnf/expression.svg "Rule expression")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>expression</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><a href='#rule-term'>term</a> { <span class='terminal'>'|'</span> <a href='#rule-term'>term</a> }*</code></td>
      </tr>
   </table>
</div>
<div id="rule-term" class="rule-box">

### term
   <div class="railroad">
      ![Rule term](images-e2bnf/term.svg "Rule term")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>term</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>{ <a href='#rule-factor'>factor</a> }+</code></td>
      </tr>
   </table>
</div>
<div id="rule-factor" class="rule-box">

### factor
   <div class="railroad">
      ![Rule factor](images-e2bnf/factor.svg "Rule factor")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>factor</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><a href='#rule-item'>item</a></code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code> <span class='terminal'>'['</span> <a href='#rule-expression'>expression</a> <span class='terminal'>']'</span></code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code> <span class='terminal'>'('</span> <a href='#rule-expression'>expression</a> <span class='terminal'>')'</span></code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code> <span class='terminal'>'{'</span> <a href='#rule-expression'>expression</a> <span class='terminal'>'}'</span> ( <span class='terminal'>'+'</span> | <span class='terminal'>'*'</span> )</code></td>
      </tr>
   </table>
</div>
<div id="rule-item" class="rule-box">

### item
   <div class="railroad">
      ![Rule item](images-e2bnf/item.svg "Rule item")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>item</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>[ <a href='#rule-item_name'>item_name</a> ] ( <a href='#rule-literal'>literal</a> | <a href='#tokendef-tokenid'>TOKENID</a> | <a href='#tokendef-ident'>IDENT</a> )</code></td>
      </tr>
   </table>
</div>
<div id="rule-item_name" class="rule-box">

### item_name
   <div class="railroad">
      ![Rule item_name](images-e2bnf/item_name.svg "Rule item_name")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>item_name</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='factor-name'>name=</span><a href='#tokendef-ident'>IDENT</a> <span class='terminal'>'='</span> [ [ <span class='terminal'>'?'</span> <span class='factor-name'>check=</span><a href='#tokendef-ident'>IDENT</a> ] <span class='terminal'>'+'</span> ]</code></td>
      </tr>
   </table>
</div>
<div id="rule-literal" class="rule-box">

### literal
   <div class="railroad">
      ![Rule literal](images-e2bnf/literal.svg "Rule literal")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>literal</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><a href='#tokendef-string'>STRING</a></code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code> <a href='#tokendef-rstring'>RSTRING</a></code></td>
      </tr>
   </table>
</div>
<div id="rule-token_def" class="rule-box">

### token_def
   <div class="railroad">
      ![Rule token_def](images-e2bnf/token_def.svg "Rule token_def")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>token_def</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><a href='#tokendef-tokenid'>TOKENID</a> <span class='terminal'>'='</span> ( <a href='#tokendef-string'>STRING</a> | <a href='#tokendef-regexp'>REGEXP</a> ) [ <a href='#tokendef-modifier'>MODIFIER</a> ]</code></td>
      </tr>
   </table>
</div>

## TokenId definitions
<div id="tokendef-ident" class="token-box">
   <h3>IDENT</h3>
   <table class="rule">
      <tr>
         <td class="name"><code>IDENT</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>[a-z][a-z0-9_]*</code></td>
      </tr>
   </table>
</div>
<div id="tokendef-tokenid" class="token-box">
   <h3>TOKENID</h3>
   <table class="rule">
      <tr>
         <td class="name"><code>TOKENID</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>[A-Z][A-Z0-9_]*</code></td>
      </tr>
   </table>
</div>
<div id="tokendef-string" class="token-box">
   <h3>STRING</h3>
   <table class="rule">
      <tr>
         <td class="name"><code>STRING</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>"(.*?)"</code></td>
      </tr>
   </table>
</div>
<div id="tokendef-regexp" class="token-box">
   <h3>REGEXP</h3>
   <table class="rule">
      <tr>
         <td class="name"><code>REGEXP</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>\/(.*?)\/</code></td>
      </tr>
   </table>
</div>
<div id="tokendef-modifier" class="token-box">
   <h3>MODIFIER</h3>
   <table class="rule">
      <tr>
         <td class="name"><code>MODIFIER</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>[a-z]+</code></td>
      </tr>
   </table>
</div>
<div id="tokendef-rstring" class="token-box">
   <h3>RSTRING</h3>
   <table class="rule">
      <tr>
         <td class="name"><code>RSTRING</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>'(.*?)'</code></td>
      </tr>
   </table>
</div>
