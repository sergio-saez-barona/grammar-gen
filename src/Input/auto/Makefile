
IGRAMMAR_TOOL = iti-grammar-tool
IGRAMMAR_OPTS = --debug
GRAMMAR_FILE = grammar.ebnf

NAMESPACE = 'IGrammar\Input'

default:
	${IGRAMMAR_TOOL} code --lang php --ns ${NAMESPACE} ${IGRAMMAR_OPTS} -o code ${GRAMMAR_FILE}

check:
	${IGRAMMAR_TOOL} check ${GRAMMAR_FILE}

html:
	${IGRAMMAR_TOOL} html -o doc.html ${GRAMMAR_FILE}

clean:
	@rm -rvf code

install:
	@cp --backup=t -v code/*.php ..
