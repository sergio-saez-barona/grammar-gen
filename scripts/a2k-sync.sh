#! /bin/bash -e
#
# @file a2k-sync
#
# @author Instituto Tecnologico de Informatica.
#
# @brief
#    Perfomrs a synchronization from trunk to the current feature branch
#

PROJECT=art2kitekt
PACKAGE=iti-grammar-tool

SCRIPTNAME=$(basename $0)

export PATH=$PATH:$(pwd)/$(dirname $0)

script_error=0
verbose="/dev/stderr"

#
# Functions
#

function info {
    echo "(II) $@" >> $verbose
}

function error {
    echo "(EE) $@" >&2
}

function set_error {
    script_error=1
}

function clear_error {
    script_error=0
}

function checkpoint {
    if [ ${script_error} -ne 0 ] ; then
        error "Execution of ${SCRIPTNAME} ABORTED!"
        exit 1
    fi
}

function checkdir {
    if [ "$2" = "" ] ; then
        mesg="Required directory '$1'"
    else
        mesg=$2
    fi
    if [ ! -d $1 ] ; then 
        error "$mesg: FAILED."
        set_error
    else
        info "$mesg: OK."
    fi 
}

export LANG="C"

#
# Main matter
#

export LANG="C"

USER=$(id -un)

TICKET="XXX"
if [ $# -eq 1 ]; then
    TICKET=$1
fi

read -e -p "(QQ) TRAC USER: "        -i "${USER}" TRAC_USER
read -e -p "(QQ) TICKET: "           -i "${TICKET}" TICKET
read -e -p "(QQ) BRANCH: "           -i "${TRAC_USER}-${TICKET}" BRANCH

BASE_URL="https://projects.iti.upv.es/svn/$PROJECT"
TRUNK_URL="${BASE_URL}/trunk/$PACKAGE"
BRANCH_URL="${BASE_URL}/branches/$BRANCH"

checkdir ../../../../${PROJECT}/branches/$BRANCH/${PACKAGE} "You have to be in the BRANCH directory (${PROJECT}/branches/$BRANCH/${PACKAGE})"
checkpoint

info "Going to: "
info " $ svn update"
svn update
info " $ svn merge $TRUNK_URL"
svn merge $TRUNK_URL
info " $ svn st -u"
svn st -u
MESSAGE_COMMIT="BRANCH - syncing $BRANCH with TRUNK"
info " $ svn ci -m \"${MESSAGE_COMMIT}\" ."
info "Press a key to proceed or Ctrl-C to cancel."
read
svn ci -m "${MESSAGE_COMMIT}" .
info "Done!"
info ""
CHANGESET_BRANCH=`svn info . | grep 'Changed' | grep 'Rev' | awk '{print $4}'`
info "["${CHANGESET_BRANCH}"]: ${MESSAGE_COMMIT}"
info ""
info ""
info "Bye.-"
