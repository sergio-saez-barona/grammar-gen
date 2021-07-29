
# EBNF grammar railroad

[[_TOC_]]

## Rule definitions
<div id="rule-class_spec" class="rule-box">

### class_spec
   <div class="railroad">
      ![Rule class_spec](images/class_spec.svg "Rule class_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>class_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='terminal'>"class"</span> <span class='factor-name'>name=</span><a href='#tokendef-ident'>IDENT</a> [ <span class='terminal'>"extends"</span> <span class='factor-name'>superclass=</span><a href='#tokendef-ident'>IDENT</a> ] [ <span class='terminal'>"implements"</span> <span class='factor-name'>interface=</span><a href='#tokendef-ident'>IDENT</a> { <span class='terminal'>','</span> <span class='factor-name'>interface=</span><a href='#tokendef-ident'>IDENT</a> }* ] <span class='terminal'>'{'</span> { <span class='factor-name'>member=</span><a href='#rule-member_spec'>member_spec</a> }* <span class='terminal'>'}'</span></code></td>
      </tr>
   </table>
</div>
<div id="rule-member_spec" class="rule-box">

### member_spec
   <div class="railroad">
      ![Rule member_spec](images/member_spec.svg "Rule member_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>member_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='factor-name'>member_spec=</span><a href='#rule-attribute_spec'>attribute_spec</a></code></td></tr><tr><td>&nbsp;</td><td><code>|</code></td><td><code> <span class='factor-name'>member_spec=</span><a href='#rule-reference_spec'>reference_spec</a></code></td>
      </tr>
   </table>
</div>
<div id="rule-attribute_spec" class="rule-box">

### attribute_spec
   <div class="railroad">
      ![Rule attribute_spec](images/attribute_spec.svg "Rule attribute_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>attribute_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='factor-name'>name=</span><a href='#tokendef-ident'>IDENT</a> <span class='terminal'>':'</span> <span class='factor-name'>type=</span><a href='#tokendef-ident'>IDENT</a></code></td>
      </tr>
   </table>
</div>
<div id="rule-reference_spec" class="rule-box">

### reference_spec
   <div class="railroad">
      ![Rule reference_spec](images/reference_spec.svg "Rule reference_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>reference_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='factor-name'>name=</span><a href='#tokendef-ident'>IDENT</a> <span class='terminal'>'-&gt;'</span> <span class='factor-name'>type=</span><a href='#tokendef-ident'>IDENT</a></code></td>
      </tr>
   </table>
</div>

## TokenId definitions
