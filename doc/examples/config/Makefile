#
# Generates the parser (cdt-grammar-gen) and the model (cdt-datamodel-tool) of the example.
# The tools can be given with their path, e.g.:
#   make GRAMMAR_GEN=../../../bin/cdt-grammar-gen CDMT=../../../../datamodel-tool/bin/cdt-datamodel-tool
#
GRAMMAR_GEN = cdt-grammar-gen
CDMT = cdt-datamodel-tool

.PHONY : all parser model doc clean

all: parser model

# Parser, scanner and constants in src/Parser (namespace Demo\Parser), building objects of Demo\Model
parser:
	@rm -rf src/Parser
	${GRAMMAR_GEN} generate --lang php --ns 'Demo\Parser' --model 'Demo\Model' -o src/Parser grammar/config.ebnf

# Model classes in src/Model (package Demo.Model -> namespace Demo\Model)
model:
	@rm -rf auto src/Model && mkdir -p src/Model
	${CDMT} php -o auto model/config.cdml
	@cp auto/php/Demo/Model/*.php src/Model/
	@rm -rf auto

# Railroad documentation of the grammar (the images are written in the current directory,
# so the tool is run from doc/ with an absolute path if a path was given)
GRAMMAR_GEN_ABS = $(if $(findstring /,${GRAMMAR_GEN}),$(abspath ${GRAMMAR_GEN}),${GRAMMAR_GEN})
doc:
	@mkdir -p doc
	cd doc && ${GRAMMAR_GEN_ABS} markdown -o config.md ../grammar/config.ebnf

clean:
	@rm -rf src/Parser src/Model auto doc vendor composer.lock
