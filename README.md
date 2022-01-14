# iti-grammar-tool

A tool to document and generate parser code from EBNF grammars.

The tool is able to:

* Generate HTML and Markdown documentation using railroads/syntax diagrams. 

* Export the EBNF grammar in DOM/XML format. 

* Generate a full implementation of the parser/scanner in PHP for LL(k) grammars. 

* It is able to fill an AST data model compatible with the interface generated using IDML. 

It also has several filters and commands to check the grammar correctness, simplify the grammar in several ways and/or discard unused rules. 

The documentation about the input grammar can be found [here](doc/GRAMMAR-es.md) (in Spanish).

Teh documentation about how to use the generated code can be found [here](doc/USAGE-es.md) (in Spanish).
 
