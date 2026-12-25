
GRAMMAR_GEN = cdt-grammar-gen
GRAMMAR_GEN_OPTS =
GRAMMAR_FILE = grammar.ebnf

PARSER_NS = 'Ssaezba\GrammarGen\Input'

MODEL_NS = 'Ssaezba\GrammarGen\Input'

default:
	${GRAMMAR_GEN} generate --lang php --ns ${PARSER_NS} --model ${MODEL_NS} ${GRAMMAR_GEN_OPTS} -o code ${GRAMMAR_FILE}

check:
	${GRAMMAR_GEN} check ${GRAMMAR_FILE}

html:
	${GRAMMAR_GEN} html -o doc.html ${GRAMMAR_FILE}

clean:
	@rm -rvf code

install:
	@cp --backup=t -v code/*.php ..
