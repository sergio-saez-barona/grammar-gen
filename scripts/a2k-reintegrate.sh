#! /bin/bash -e
#
# @file a2k-reintegrate.sh
#
# @author Instituto Tecnologico de Informatica.
#
# @brief
#    Perfomrs a branch merge into the main trunk directory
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

function warning {
    echo "(WW) $@" >> $verbose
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

function get_description {
    PASSDIR=${HOME}/.iti
    PASSFILE=${PASSDIR}/trac_password
    PASS=""
    if [ -f "${PASSFILE}" ]; then
      PASS=`grep "^${TRAC_USER}" ${PASSFILE} | sed "s/^${TRAC_USER}=//" | base64 --decode`
    fi
    if [ -z "$PASS" ]; then
      read -s -e -p "(QQ) TRAC PASSWORD (empty to ignore): " PASS
      if [ ! -d "${PASSDIR}" ]; then
        mkdir -p ${PASSDIR}
      fi
      echo ${TRAC_USER}=`echo ${PASS} | base64` > ${PASSFILE}
      chmod go-rwx ${PASSFILE} 
      echo > $verbose #new line for read in -s mode
    fi
    [ -z "$PASS" ] || echo `wget -q --http-user=${TRAC_USER} --http-password=${PASS} ${TICKET_URL} -O - | grep -a '<span class="summary">' | sed 's#.*"summary">\(.*\)</span.*#\1#'`
}

#
# Main matter
#

export LANG="C"

USER=$(id -un)

checkdir ../../../${PROJECT}/trunk/${PACKAGE} "You have to be in the main trunk directory (${PROJECT}/trunk/${PACKAGE})"
checkpoint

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

TICKET_URL="https://projects.iti.upv.es/trac/$PROJECT/ticket/${TICKET}"
DESCRIPTION=`get_description`

read -e -p "(QQ) DESCRIPTION: " -i "${DESCRIPTION:-'Descripción corta'}" DESCRIPTION

info "URL: $BRANCH_URL"

DEVELOPER=`svn info $BRANCH_URL | grep Author | awk '{}{print $4}'`
info "DEVELOPER: " $DEVELOPER
DATE=`date +%F`

CSLIST=$(svn --stop-on-copy log $BRANCH_URL | awk '$2 == "|" { print $1;}' | cut -c2- | sort -n | tail -n +1 | tr "\n" ",")
CHANGESETS=${CSLIST%,}

# Update the current trunk directory
svn up
# Try to merge branch changes into trunk directory
echo svn merge $BRANCH_URL/${PACKAGE}
info "Press a key to proceed or Ctrl-C to cancel."
read
svn merge $BRANCH_URL/${PACKAGE}

# Update software version
if [ -d debian ] ; then
    MESSAGE_LOG="**TRUNK** ($DATE) <$DEVELOPER> $DESCRIPTION. #$TICKET."
    info "Log message: $MESSAGE_LOG"
    dch "$MESSAGE_LOG"
else
    warning "No debian directory found!"
fi

# Subir al SVN
MESSAGE_COMMIT="TRUNK - ${PACKAGE} - Merge from branch $BRANCH. Performed by $DEVELOPER. Described in #$TICKET."
echo svn ci -m \"${MESSAGE_COMMIT}\" .
info "Press a key to proceed or Ctrl-C to cancel."
read
svn ci -m "${MESSAGE_COMMIT}" .

CHANGESET_TRUNK=`svn info . | grep 'Changed' | grep 'Rev' | awk '{print $4}'`

info ""
info "A join has been performed from a BRANCH ${BRANCH} into TRUNK/${PACKAGE} with the following data:"
info "  PACKAGE:        $PACKAGE"
info "  CHANGESETS:     $CHANGESETS"
info "  DEVELOPER:      $DEVELOPER"
info "  TICKET:         $TICKET"
info "  TICKET URL:     $TICKET_URL"
info "  BRANCH:         $BRANCH"
info "  DESCRIPTION:    $DESCRIPTION"
info "  DATE:           $DATE"
info "  MESSAGE LOG:    $MESSAGE_LOG"
info "  MESSAGE COMMIT: $MESSAGE_COMMIT"
info "  TRUNK REV:      $CHANGESET_TRUNK"
info ""
info "["${CHANGESET_TRUNK}"]: Merge from BRANCH ${BRANCH} applied to TRUNK/${PACKAGE}."
info ""
