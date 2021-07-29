
# EBNF grammar railroad

[[_TOC_]]

## Rule definitions
<div id="rule-model_spec" class="rule-box">

### model_spec
   <div class="railroad">
      ![Rule model_spec](images/model_spec.svg "Rule model_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>model_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>{ <span class='factor-name'>class=</span><a href='#rule-class_spec'>class_spec</a> }+</code></td>
      </tr>
   </table>
</div>
<div id="rule-class_spec" class="rule-box">

### class_spec
   <div class="railroad">
      ![Rule class_spec](images/class_spec.svg "Rule class_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>class_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><a href='#rule-class_def'>class_def</a> <span class='terminal'>'{'</span> <a href='#rule-class_body'>class_body</a> <span class='terminal'>'}'</span></code></td>
      </tr>
   </table>
</div>
<div id="rule-class_def" class="rule-box">

### class_def
   <div class="railroad">
      ![Rule class_def](images/class_def.svg "Rule class_def")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>class_def</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='terminal'>"class"</span> <span class='factor-name'>name=</span><a href='#tokendef-ident'>IDENT</a> [ <span class='terminal'>"extends"</span> <span class='factor-name'>superclass=</span><a href='#tokendef-ident'>IDENT</a> ] [ <a href='#rule-interfaces_list'>interfaces_list</a> ]</code></td>
      </tr>
   </table>
</div>
<div id="rule-interfaces_list" class="rule-box">

### interfaces_list
   <div class="railroad">
      ![Rule interfaces_list](images/interfaces_list.svg "Rule interfaces_list")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>interfaces_list</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='terminal'>"implements"</span> <span class='factor-name'>interface=</span><a href='#rule-interface_spec'>interface_spec</a> { <span class='terminal'>','</span> <span class='factor-name'>interface=</span><a href='#rule-interface_spec'>interface_spec</a> }*</code></td>
      </tr>
   </table>
</div>
<div id="rule-interface_spec" class="rule-box">

### interface_spec
   <div class="railroad">
      ![Rule interface_spec](images/interface_spec.svg "Rule interface_spec")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>interface_spec</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code><span class='factor-name'>visibility=</span><a href='#rule-interface_visibility'>interface_visibility</a> <span class='factor-name'>name=</span><a href='#tokendef-ident'>IDENT</a></code></td>
      </tr>
   </table>
</div>
<div id="rule-interface_visibility" class="rule-box">

### interface_visibility
   <div class="railroad">
      ![Rule interface_visibility](images/interface_visibility.svg "Rule interface_visibility")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>interface_visibility</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>[ <span class='terminal'>"public"</span> | <span class='terminal'>"protected"</span> ]</code></td>
      </tr>
   </table>
</div>
<div id="rule-class_body" class="rule-box">

### class_body
   <div class="railroad">
      ![Rule class_body](images/class_body.svg "Rule class_body")
   </div>
   <table class="rule">
      <tr>
         <td class="name"><code>class_body</code></td>
         <td class="assign"><code>::=</code></td>
         <td class="def"><code>{ <span class='factor-name'>member=</span><a href='#rule-member_spec'>member_spec</a> }*</code></td>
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
