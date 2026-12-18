#!/usr/bin/env bash
# Checks that the package version is the same in the build config, README and changelog.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"

pkg_version="$(sed -n "s/.*define('PKG_VERSION', '\([^']*\)').*/\1/p" "$root/_build/build.config.php")"
readme_version="$(sed -n 's/.*version-\([0-9.]*\)--pl.*/\1/p' "$root/README.md" | head -1)"
changelog_version="$(sed -n 's/^\([0-9][0-9.]*\)-pl$/\1/p' "$root/core/components/modalconsole/docs/changelog.txt" | head -1)"

echo "build.config.php: ${pkg_version:-<empty>}"
echo "README.md:        ${readme_version:-<empty>}"
echo "changelog.txt:    ${changelog_version:-<empty>}"

if [ -z "$pkg_version" ] || [ "$pkg_version" != "$readme_version" ] || [ "$pkg_version" != "$changelog_version" ]; then
    echo "Version mismatch" >&2
    exit 1
fi

echo "Versions match: $pkg_version"
