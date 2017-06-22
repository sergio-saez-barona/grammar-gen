#/bin/bash -eu
#
# @file a2k-trunk-to-branch
#
# @author Instituto Tecnologico de Informatica.
#
# Time-stamp: <2016-04-27 07:05:36 (ssaez)>
#

PROJECT=art2kitekt
PACKAGE=iti-grammar-tool

SCRIPTNAME=$(basename $0)

verbose="/dev/stderr"

#
# Functions
#

function info {
    echo "(II) $@" >> $verbose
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
    # info "Getting info from ${TICKET_URL}"
    [ -z "$PASS" ] || echo `wget -q --http-user=${TRAC_USER} --http-password=${PASS} ${TICKET_URL} -O - | grep -a '<span class="summary">' | sed 's#.*"summary">\(.*\)</span.*#\1#'`
}

#
# Main matter
#

export LANG="C"

USER=$(id -un)

TICKET="XXX"
if [ $# -eq 1 ]; then
    TICKET=$1
fi

read -e -p "(QQ) DEVELOPER: "   -i "${USER}" DEVELOPER
read -e -p "(QQ) TICKET: "      -i "${TICKET}" TICKET

TRAC_USER=${DEVELOPER}
TICKET_URL="https://projects.iti.upv.es/trac/$PROJECT/ticket/${TICKET}"
DESCRIPTION=`get_description`

read -e -p "(QQ) DESCRIPTION: " -i "${DESCRIPTION:-'Descripción corta'}" DESCRIPTION
read -e -p "(QQ) BRANCH: "      -i "${DEVELOPER}-${TICKET}" BRANCH

BASEURL="https://projects.iti.upv.es/svn/$PROJECT"
TRUNKURL="${BASEURL}/trunk/$PACKAGE"
BRANCHURL="${BASEURL}/branches/$BRANCH"

info "URL: $BRANCHURL"

REVISION=$(svn info ${TRUNKURL} |  awk '$0 ~ "Last Changed Rev" {print $4}' )

info "TRUNK REV: $REVISION"

DATE=`date +%F`

# Loading version info
# Pending

# Commit changes to SVN
MESSAGE_COMMIT="BRANCH $BRANCH: From revision r$REVISION. Performed by $DEVELOPER. Described in #$TICKET."
svn mkdir $BRANCHURL -m "${MESSAGE_COMMIT}"
svn copy ${TRUNKURL} ${BRANCHURL} -m "${MESSAGE_COMMIT}"

info ""
info "Branch $BRANCH has been created from TRUNK/${PACKAGE} with the following data:"
info "  PACKAGE:     $PACKAGE"
info "  DEVELOPER:   $DEVELOPER"
info "  TICKET:      $TICKET"
info "  DESCRIPTION: $DESCRIPTION"
info "  DATE:        $DATE"
info "  TRUNK REV:   $REVISION"
info "  MESSAGE:     $MESSAGE_COMMIT"
info ""
