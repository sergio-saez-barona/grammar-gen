OPTIONS=-L php --ns "Example\\Parser" --model "Example\\Model"

.PHONY: default code

default: code

code: 
	@iti-grammar-tool code ${OPTIONS} -o code rule-type.e2bnf

check:
	@iti-grammar-tool check rule-type.e2bnf

clean:
	@rm -rfv code
