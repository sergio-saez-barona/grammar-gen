#
# Generates the PHP code of the model (model.cdml) with cdt-datamodel-tool, and merges it into
# the parent directory keeping the hand-written code (*Operations.php traits).
#
ROOTDIR=$(shell git rev-parse --show-toplevel 2>/dev/null)
# cdt-datamodel-tool and cdt-merge-php come with the development dependency ssaezba/datamodel-tool
CDMT = ${ROOTDIR}/vendor/bin/cdt-datamodel-tool
MERGE_PHP = ${ROOTDIR}/vendor/bin/cdt-merge-php
# The CDML models published by the installed packages (cdml/ directories) are found automatically
INCLUDES =
# The classes of src/Code extend the model classes and override some access methods
PHP_FLAGS = --no-final-accessors
FILES = model.cdml
.PHONY : default php php-json install-php clean-php all-php
default: php
PHP-DIR = auto/php
PHP-OUT = ${PHP-DIR}/Ssaezba/GrammarGen/Model
PHP-TARGET = ..
php: clean-php
	@echo "\n### Generating PHP code ...\n"
	@${CDMT} php ${PHP_FLAGS} ${INCLUDES} -o auto ${FILES}
php-json: php
	@echo "\n### Generating PHP JSON code ...\n"
	@${CDMT} php -s json ${PHP_FLAGS} ${INCLUDES} -o auto ${FILES}
install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code to be copied!\n" && exit 1)
	@echo "\n### Copying PHP code ...\n"
	@${MERGE_PHP} ${PHP-OUT} ${PHP-TARGET}
clean-php:
	@test -d ${PHP-DIR} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-DIR} || true
all-php: php-json install-php
