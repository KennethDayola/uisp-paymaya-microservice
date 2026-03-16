#!/bin/bash

if [ "$1" == "share" ];
then
    echo "Server start start public sharing..."
    slim share --port 8000
elif [ "$2" == "close" ];
then
    echo "Server close publish sharing..."
    slim stop
else
    echo "Usage: $0 {share|close}"
fi