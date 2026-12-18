# Contributing

- Use conventional commit prefixes: `feat:`, `fix:`, `perf:`, `refactor:`, `docs:`, `build:`, `ci:`, `test:`, `chore:`.
- One logical change per pull request. Describe how it was tested on MODX 2 and MODX 3; the [Docker dev stand](README.md#docker-dev-stand) runs both versions.
- Before pushing, run:

  ```bash
  composer install
  composer test
  bash _build/check-versions.sh
  ```

- The package version lives in three places: `_build/build.config.php`, the README badge and the first line of `core/components/modalconsole/docs/changelog.txt`. Add changelog entries under the current version section.

## Release checklist

1. Bump the version in the three places above and add the changelog section.
2. Merge the changes into `master`.
3. Tag the merge commit exactly as `v<PKG_VERSION>` (for example `v1.1.4`) and push the tag.
4. The `Release` workflow builds the transport package and publishes the GitHub release.
