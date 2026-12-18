# Contributing

- Use conventional commit prefixes: `feat:`, `fix:`, `refactor:`, `docs:`, `build:`, `test:`, `chore:`.
- One logical change per pull request. Describe how it was tested on MODX 2 and MODX 3.
- Before pushing, run:

  ```bash
  composer test
  bash _build/check-versions.sh
  ```

- The package version lives in three places: `_build/build.config.php`, the README badge and the first line of `core/components/modalconsole/docs/changelog.txt`. Add changelog entries under the current version section.
- Releases are built from `v<version>` tags.
