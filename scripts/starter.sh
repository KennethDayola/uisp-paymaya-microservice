#!/bin/bash

if [ "$1" == "start" ]; then
    echo "Starting docker containers..."
    docker compose -f compose.prod.yaml -f compose.dev.yaml up -d
elif [ "$1" == "stop" ]; then
    echo "Stopping docker containers..."
    docker compose -f compose.prod.yaml -f compose.dev.yaml down
elif [ "$1" == "build" ]; then
    echo "Building and starting docker containers..."
    docker compose -f compose.prod.yaml -f compose.dev.yaml up -d --build
else
    echo "Usage: $0 {start|stop|build}"
fi
