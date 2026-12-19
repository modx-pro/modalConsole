#!/usr/bin/env bash
# Checks that the package version is the same in the build config, README and changelog.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"

pkg_matches="$(grep -c "define('PKG_VERSION'" "$root/_build/build.config.php" || true)"
if [ "$pkg_matches" -ne 1 ]; then
    echo "Expected exactly one PKG_VERSION in build.config.php, found $pkg_matches" >&2
    exit 1
fi
pkg_version="$(sed -n "s/.*define('PKG_VERSION', '\([^']*\)').*/\1/p" "$root/_build/build.config.php")"

# The first matching badge in README.
readme_version="$(awk '
    match($0, /version-[0-9.]+--pl/) {
        v = substr($0, RSTART + 8, RLENGTH - 8)
        sub(/--pl$/, "", v)
        print v
        exit
    }
' "$root/README.md")"

# The first version section of the changelog must be the current version.
changelog_version="$(awk '/^## \[[0-9.]+\]/ { v = $0; sub(/^## \[/, "", v); sub(/\].*/, "", v); print v; exit }' \
    "$root/core/components/modalconsole/docs/changelog.txt")"

echo "build.config.php: ${pkg_version:-<empty>}"
echo "README.md:        ${readme_version:-<empty>}"
echo "changelog.txt:    ${changelog_version:-<empty>}"

if [ -z "$pkg_version" ] || [ "$pkg_version" != "$readme_version" ] || [ "$pkg_version" != "$changelog_version" ]; then
    echo "Version mismatch" >&2
    exit 1
fi

echo "Versions match: $pkg_version"
