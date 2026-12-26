#!/bin/sh
# Builds dist/dr-business-entry-<version>.zip from the last commit (HEAD).
# Development files are left out through export-ignore in .gitattributes.
set -eu
cd "$(dirname "$0")/.."
version=$(sed -n 's/^ \* Version: *//p' dr-business-entry.php)
mkdir -p dist
git archive --format=zip --prefix=dr-business-entry/ -o "dist/dr-business-entry-$version.zip" HEAD
echo "dist/dr-business-entry-$version.zip"
