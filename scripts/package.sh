#!/bin/sh
set -eu
cd "$(git rev-parse --show-toplevel)"
ref=${1:-HEAD}
version=$(git show "$ref:booking-plugin.php" | sed -n 's/^ \* Version: //p' | tr -d '\r')
test -n "$version"
mkdir -p dist
archive="dist/booking-plugin-$version.zip"
git archive --format=zip --prefix=booking-plugin/ --output="$archive" "$ref" -- \
    booking-plugin.php booking-plugin-reminders.php admin assets includes templates
unzip -tq "$archive"
echo "$archive"
