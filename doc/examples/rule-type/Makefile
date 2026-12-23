OPTIONS=-L php --ns "Example\\Parser" --model "Example\\Model"

.PHONY: default code

default: code

code: 
	@ssb-grammar-gen code ${OPTIONS} -o code rule-type.e2bnf

check:
	@ssb-grammar-gen check rule-type.e2bnf

clean:
	@rm -rfv code
