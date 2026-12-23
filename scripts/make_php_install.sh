#!/bin/bash

message() {
  echo "--------------------------------------------------------"
  echo "$1"
  echo "--------------------------------------------------------"
}

generateCode() {

  DIR=$1

  if [ $# = "2" ]; then
    MAKE_COMMAND="make all-$2"
    CLEAN_COMMAND="make clean-$2"
  else
    echo "generateCode DIR TARGET"
    exit 1
  fi

  echo

  message "BEGIN $DIR"
  echo

  if cd "$DIR"; then
    pwd
  else
    message "ERROR!!! in cd $DIR exit status $?"
    exit 1
  fi
  echo

  message "$MAKE_COMMAND"
  if ${MAKE_COMMAND}; then
    message "make OK"
  else
    message "ERROR!!! in $DIR make : exit status $?"
    exit 1
  fi
  echo

  message "$CLEAN_COMMAND"
  ${CLEAN_COMMAND}

  message "END $DIR"
  echo

  cd - || exit
}

scriptPath="$(cd "$(dirname "${BASH_SOURCE[0]}")" >/dev/null && pwd)"
cd "$scriptPath"/.. || exit

message "GRAMMAR/SYNTAX-TREE"

generateCode src/Grammar/SyntaxTree/1-idml php

message "MODEL"

generateCode src/Model/1-idml php

