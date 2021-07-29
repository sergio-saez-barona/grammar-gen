OPTIONS=-L php --ns "Example\\Parser" --model "Example\\Model"

.PHONY: default code

default: code

code: 
	@iti-grammar-tool code ${OPTIONS} -o code item-name.e2bnf

clean:
	@rm -rfv code
