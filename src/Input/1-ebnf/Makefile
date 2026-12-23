
IGRAMMAR_TOOL = ssb-grammar-gen
IGRAMMAR_OPTS =
GRAMMAR_FILE = grammar.ebnf

PARSER_NS = 'Ssaezba\Grammar\Input'

MODEL_NS = 'Ssaezba\Grammar\Input'

default:
	${IGRAMMAR_TOOL} code --lang php --ns ${PARSER_NS} --model ${MODEL_NS} ${IGRAMMAR_OPTS} -o code ${GRAMMAR_FILE}

check:
	${IGRAMMAR_TOOL} check ${GRAMMAR_FILE}

html:
	${IGRAMMAR_TOOL} html -o doc.html ${GRAMMAR_FILE}

clean:
	@rm -rvf code

install:
	@cp --backup=t -v code/*.php ..
