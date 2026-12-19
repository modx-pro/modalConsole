# modalConsole

[![Version](https://img.shields.io/badge/version-1.2.0--pl-blue.svg)](core/components/modalconsole/docs/changelog.txt)
[![MODX](https://img.shields.io/badge/MODX-2.x%20%7C%203.x-green.svg)](https://modx.com)
[![License](https://img.shields.io/badge/license-GPL--2.0-orange.svg)](LICENSE)

A modal **PHP console for the MODX Revolution and MODX 3 manager**. Run PHP code
right from the manager, see the output and a query/time/memory profile, browse
your request history and save snippets as files - all in one window.

![modalConsole in the MODX 3 manager](docs/images/modalconsole-modx3.png)

![modalConsole in the MODX 2 manager](docs/images/modalconsole-modx2.png)

## Features

- **Run PHP in the manager** - output, return values and errors are shown in the console window.
- **Request profile** - SQL query count, query time, total time and memory usage for every execution.
- **History** - previous/next navigation, clear button and a configurable limit. History is kept per user in the MODX cache, so clearing the cache also clears it.
- **Files** - save the current snippet as a `.php` file and load it back later. The files path can be set per user or user group.
- **Readable output** - newlines are preserved in the result panel; the **Wrap lines** toggle switches between wrapped and horizontally scrollable output and is remembered in a cookie.
- **Formatting** - format the result output and toggle whether code is remembered in the history.
- **Hotkeys** - `Ctrl+Enter` to execute, `Esc` to close the console.
- **Configurable UI** - show or hide the console icon and override the CSS/JS files with system settings.

## Requirements

- MODX Revolution 2.x or MODX 3.x
- Manager access with the `console` permission (see [Permissions](#permissions))

## Installation

1. Open **Extras → Installer** in the MODX manager.
2. Search for `modalConsole` in the package provider list, or upload the transport package zip.
3. Install the package and clear the cache.

After installation the console icon appears on manager pages.

## Usage

1. Click the console icon to open the window.
2. Write PHP code and press `Ctrl+Enter` (or the **Execute** button).
3. Review the output and the **Queries**, **Time** and **Memory** profile.
4. Toggle **Wrap lines** to switch long output between wrapping and horizontal scrolling.
5. Use the history buttons to move between previous requests, or clear the history when done.

To disable the request history, uncheck the **Save the code** checkbox or set
`modalconsole_history_limit` to `0`.

To store a snippet, use the save button and enter a file name without the
extension. Saved files can be loaded again through the file dialog.

## Permissions

The package adds the `console` permission to the `AdministratorTemplate` and enables it in the `Administrator` policy. Sudo users always have access. Users without sudo need the `console` permission in a policy that is assigned to their user group for the `mgr` context - the simplest is to enable it in a policy they already use for manager access. After changing policies, users may need to log in again.

## System settings

| Setting | Description | Default |
| --- | --- | --- |
| `modalconsole_history_limit` | Number of requests kept in the history. `0` disables saving the request history. | `20` |
| `modalconsole_enable` | Show the console icon in the manager. | Yes |
| `modalconsole_cssUrl` | CSS file URL. Supports `{assets_url}`, `{base_url}` and `{manager_url}`. Leave empty to prevent it from loading. | `{assets_url}components/modalconsole/css/mgr/modalconsole.css` |
| `modalconsole_jsUrl` | JavaScript file URL. Supports `{assets_url}`, `{base_url}` and `{manager_url}`. Leave empty to prevent it from loading. | `{assets_url}components/modalconsole/js/mgr/modalconsole.js` |
| `modalconsole_files_path` | Path for stored files. Supports `{core_path}`, `{base_path}` and `{assets_path}`. Can be set for an individual user or user group. Do not use a web-accessible directory: saved files contain executable PHP. | `{core_path}components/modalconsole/files/` |

## Development

The transport package is built from the `_build/` directory. Inside a MODX
installation run:

```bash
cd _build
php build.transport.php
```

The package zip is written to `core/packages/`. See the
[changelog](core/components/modalconsole/docs/changelog.txt) for the release history.

### Docker dev stand

`compose.yml` runs two ready MODX sites with modalConsole installed from this repository (Docker is optional):

- MODX 2.8.8 / PHP 7.4 - http://127.0.0.1:8052
- MODX 3.2.4 / PHP 8.2 - http://localhost:8053

```bash
docker compose up -d
```

Manager credentials: `admin` / `modalconsole`. The two hosts differ on purpose: cookies are shared across ports, so `127.0.0.1` and `localhost` keep both manager sessions apart.

The component directories are symlinked into both installations, so code edits are picked up without reinstalling. Saved console snippets go to `core/components/modalconsole-dev-files/` inside the site volume, not into this repository. The first start downloads and installs MODX, so it takes a few minutes; later starts reuse the volumes.

To reset or update the stand after changing settings or the MODX version:

```bash
docker compose down -v
docker compose up -d --build
```

### Tests

```bash
composer install
composer test
```

## Contributing

Ideas, improvements and bug reports are welcome in
[GitHub issues](https://github.com/modx-pro/modalConsole/issues) and pull requests.
See [CONTRIBUTING.md](CONTRIBUTING.md) for commit conventions, checks and the release process.

## Links

- Author: Sergey Shlokov
- [Video demo](https://youtu.be/NRbc8OR__BY)
- [GitHub repository](https://github.com/modx-pro/modalConsole)

## License

Distributed under the [GNU General Public License v2.0](LICENSE).
