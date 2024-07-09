#
# DEFINES
#

DEBUG = info

SETTINGS = --ROOT-NS 'IGrammar\Grammar' --php-root-ns 'ItiCps'

# IDML

PHP_FLAGS = -F use-package-ns -F use-root-ns -F no-php-generate-providers -F php-one-line-param-list
INCLUDES =
# ITI-DATAMODEL-GEN = ../../../vendor/art2kitekt/iti-datamodel-gen/bin/iti-datamodel-gen generate -v ${DEBUG} ${SETTINGS}
ITI-DATAMODEL-GEN = iti-datamodel-gen generate -v ${DEBUG} ${SETTINGS}

FILES = $(patsubst %.idml,-i %.idml, $(sort $(wildcard *.idml)))

# RULES

.PHONY : default install clean distclean all

default: php

########################################
# PHP
########################################

.PHONY : php install-php clean-php clean-target-php all-php

PHP-OUT = php
PHP-TARGET = ..

php:
	@echo "\n### Generating PHP code ...\n"
	@${ITI-DATAMODEL-GEN} ${PHP_FLAGS} ${INCLUDES} ${FILES} -o ${PHP-OUT} -l php

install-php:
	@test -d ${PHP-OUT} || (echo "\n### Error: no code be copied!\n" && exit 1)
	@test -d ${PHP-TARGET} || mkdir -p ${PHP-TARGET}
	@echo "\n### Copying PHP code ...\n"
	@cp -vb $$(find ${PHP-OUT}/ -name "*.php" | grep -v "templates") ${PHP-TARGET}

clean-php:
	@test -d ${PHP-OUT} && echo "\n### Cleaning PHP code ...\n" || true
	@rm -rf ${PHP-OUT} || true

clean-target-php:
	@echo "\n### Cleaning previous PHP code ...\n"
	@rm -f $$(find ${PHP-TARGET}/ -name "*.php" | grep -v "Operations")

all-php: clean-php clean-target-php php install-php

########################################
# DOC
########################################

.PHONY : html clean-html all-html

DOC-OUT = doc

html:
	@${ITI-DATAMODEL-GEN} ${INCLUDES} ${FILES} -o ${DOC-OUT}/html -l doc --doc html

clean-html:
	@test -d ${DOC-OUT} && echo "\n### Cleaning doc ...\n" || true
	@rm -rf ${DOC-OUT} || true

all-html: clean-html html

########################################
# COMMON
########################################

distclean: clean-php clean-html
	@rm -rvf doc || true

install: install-php

all: all-php all-html
