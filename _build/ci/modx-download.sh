#!/usr/bin/env bash
#
# Download a MODX release and unpack it into a directory.
# Usage: modx-download.sh <version, e.g. 2.8.8> <target dir> [zip cache]

set -euo pipefail

version="${1:?MODX version is required}"
target="${2:?target directory is required}"
zip="${3:-/tmp/modx-$version-pl.zip}"
url="https://modx.s3.amazonaws.com/releases/${version}/modx-${version}-pl.zip"

# A cached zip that does not test clean (an interrupted download, an HTML
# page instead of the zip) is downloaded again.
if [ -f "$zip" ] && ! unzip -tq "$zip" > /dev/null 2>&1; then
    echo "The cached $zip is broken, downloading it again" >&2
    rm -f "$zip"
fi

if [ ! -f "$zip" ]; then
    mkdir -p "$(dirname "$zip")"
    curl -fsSL --retry 3 --connect-timeout 10 --max-time 300 -o "$zip.part" "$url"
    if ! unzip -tq "$zip.part" > /dev/null 2>&1; then
        rm -f "$zip.part"
        echo "Could not download a valid MODX $version zip from $url" >&2
        exit 1
    fi
    mv "$zip.part" "$zip"
fi

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
unzip -q "$zip" -d "$tmp"
mkdir -p "$target"
cp -a "$tmp/modx-${version}-pl/." "$target/"
