OPTIONS=-L php --ns "Example\\Parser" --model "Example\\Model"

.PHONY: default code

default: code

code: 
	@cdt-grammar-gen code ${OPTIONS} -o code rule-type.e2bnf

check:
	@cdt-grammar-gen check rule-type.e2bnf

clean:
	@rm -rfv code
