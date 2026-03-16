#!/bin/bash

if [ "$1" == "start" ];
then 
    echo "docker container start running..."
    ./vendor/bin/sail up

elif [ "$2" == "stop" ];
then 
echo "docker container stop running"
    ./vendor/bin/sail down

elif [ "$3" == "build" ];
then
    echo "start building container..."
    ./vendor/bin/sail up --build
else
    echo "Usage: $0 {start|stop|build}"
fi
