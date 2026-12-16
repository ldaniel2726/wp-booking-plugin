#!/bin/sh
set -eu
cd "$(dirname "$0")"
for suite in *.php; do
    [ "$suite" = bootstrap.php ] || php "$suite"
done
