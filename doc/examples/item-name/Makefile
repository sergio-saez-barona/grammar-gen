OPTIONS=-L php --ns "Example\\Parser" --model "Example\\Model"

.PHONY: default code

default: code

code: 
	@ssb-grammar-gen code ${OPTIONS} -o code item-name.e2bnf

clean:
	@rm -rfv code
