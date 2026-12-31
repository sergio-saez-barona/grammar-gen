#
# Regenerates the code of cdt-grammar-gen from its own specifications:
#
#   model/model.cdml        -> ../src/Model                model of the parsed grammars, with its JSON serialization
#   model/syntax-tree.cdml  -> ../src/Grammar/SyntaxTree   syntax tree used by the generators (transient)
#   grammar/grammar.ebnf    -> (no code)                   the EBNF language with annotations; its parser in src/Input
#                                                          is hand-written, so the grammar is only checked and documented
#
# Run it from the root of the repository with 'composer generate' (or 'make -C spec'). cdt-datamodel-tool and
# cdt-merge-php come with the development dependency ssaezba/datamodel-tool. The merge keeps the hand-written
# *Operations.php traits: running it twice must change nothing. Everything is written in auto/ first, and auto/ is
# removed at the end.
#
ROOTDIR = ..
CDMT = ${ROOTDIR}/vendor/bin/cdt-datamodel-tool
MERGE = ${ROOTDIR}/vendor/bin/cdt-merge-php
GRAMMAR_GEN = ${ROOTDIR}/bin/cdt-grammar-gen

# The classes of src/Code extend the model classes and override some access methods
CDMT_FLAGS = --no-final-accessors

GRAMMAR = grammar/grammar.ebnf

.PHONY: all model model-grammar model-syntax-tree check grammar-doc clean

all: model

model: model-grammar model-syntax-tree

# Model of the grammars (Ssaezba\GrammarGen\Model) in ../src/Model
model-grammar:
	@rm -rf auto
	${CDMT} php ${CDMT_FLAGS} -o auto model/model.cdml
	${CDMT} php -s json ${CDMT_FLAGS} -o auto model/model.cdml
	${MERGE} auto/php/Ssaezba/GrammarGen/Model ${ROOTDIR}/src/Model
	@rm -rf auto

# Syntax tree (Ssaezba\GrammarGen\Grammar\SyntaxTree) in ../src/Grammar/SyntaxTree
model-syntax-tree:
	@rm -rf auto
	${CDMT} php ${CDMT_FLAGS} -o auto model/syntax-tree.cdml
	${MERGE} auto/php/Ssaezba/GrammarGen/Grammar/SyntaxTree ${ROOTDIR}/src/Grammar/SyntaxTree
	@rm -rf auto

# Checks the specifications without generating anything
check:
	${GRAMMAR_GEN} check ${GRAMMAR}
	${CDMT} check model/model.cdml
	${CDMT} check model/syntax-tree.cdml

# Documentation of the EBNF language (railroad diagrams) in auto/doc
grammar-doc:
	@mkdir -p auto/doc
	${GRAMMAR_GEN} html -f inline -o auto/doc/grammar.html ${GRAMMAR}
	${GRAMMAR_GEN} markdown -o auto/doc/grammar.md ${GRAMMAR}
	${GRAMMAR_GEN} dom -o auto/doc/grammar.xml ${GRAMMAR}

clean:
	rm -rf auto
