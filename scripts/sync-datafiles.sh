#!/usr/bin/env bash
set -Eeuo pipefail

cd "$(dirname "$0")/.."

rsync -avhz \
    --progress \
    --partial \
    --delete \
    "$@" \
    ./datafiles/ \
    mikrus:/opt/coverage-api/datafiles/

echo "Datafiles synchronization completed."
