#!/bin/bash

if [ $# -eq 2 ]
then 
    if [ $1 = "install" -a -d $2 ]
    then
        echo "+-------------------------+"
        echo "| HPPPP                   |"
        echo "+-------------------------+"
        echo "| Copying ...             |"
        cp -r -u -p hpppp/* $2
        echo "+-------------------------+"
        echo "| Installed               |"
        echo "+-------------------------+"
    else 
        echo "  Use install with a directory to install the package"
        echo "  Example: ./install.sh install /opt/lampp/htdocs/"
    fi
else
    echo "  Use install with a directory to install the package"
    echo "  Example: ./install.sh install /opt/lampp/htdocs/"
fi