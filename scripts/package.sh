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
# Verify each tracked runtime file, including new templates and helpers.
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
git ls-tree -r --name-only "$ref" -- booking-plugin.php booking-plugin-reminders.php admin assets includes templates \
    | sed 's|^|booking-plugin/|' | LC_ALL=C sort > "$work/expected"
unzip -Z1 "$archive" | grep -v '/$' | LC_ALL=C sort > "$work/actual"
diff -u "$work/expected" "$work/actual"
unzip -p "$archive" booking-plugin/booking-plugin.php | grep -Fxq " * Version: $version"
echo "$archive"
