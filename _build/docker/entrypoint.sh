#!/usr/bin/env bash
# Prepares a MODX dev site with modalConsole from the mounted repository.
set -euo pipefail

site="/var/www/html"
marker="$site/.modalconsole-installed"

# Wait for the database (about 2 minutes at most).
for i in $(seq 1 60); do
    if php -r 'exit(@fsockopen(getenv("DB_HOST"), 3306) ? 0 : 1);'; then
        break
    fi
    if [ "$i" -eq 60 ]; then
        echo "Database ${DB_HOST} is not reachable" >&2
        exit 1
    fi
    echo "Waiting for ${DB_HOST}..."
    sleep 2
done

if [ -d "$site/setup" ]; then
    echo "MODX setup did not finish. Reset the stand: docker compose down -v" >&2
    exit 1
fi

if [ ! -f "$site/core/config/config.inc.php" ]; then
    echo "Installing MODX ${MODX_VERSION}..."
    bash /extra/_build/ci/modx-download.sh "$MODX_VERSION" "$site"
    MODX_ROOT="$site" \
    DB_HOST="$DB_HOST" DB_NAME="$DB_NAME" DB_USER="$DB_USER" DB_PASSWORD="$DB_PASSWORD" \
    MODX_ADMIN_USER="$MODX_ADMIN_USER" MODX_ADMIN_PASSWORD="$MODX_ADMIN_PASSWORD" \
    MODX_HTTP_HOST="$MODX_HTTP_HOST" \
        bash /extra/_build/ci/modx-setup.sh
fi

if [ ! -f "$marker" ] || [ "$(cat "$marker")" != "$MODX_VERSION" ]; then
    echo "Installing modalConsole from /extra..."
    rm -rf /tmp/mc-src
    mkdir -p /tmp/mc-src
    cp -a /extra/_build /extra/core /extra/assets /tmp/mc-src/
    sed -i "s/define('PKG_AUTO_INSTALL', false);/define('PKG_AUTO_INSTALL', true);/" /tmp/mc-src/_build/build.config.php
    if ! grep -q "PKG_AUTO_INSTALL', true" /tmp/mc-src/_build/build.config.php; then
        echo "Could not enable auto install in build.config.php" >&2
        exit 1
    fi
    php -r '$_SERVER["MODX_BASE_PATH"] = "/var/www/html/"; chdir("/tmp/mc-src/_build"); require "build.transport.php";'
    # The build script does not fail when the package install fails.
    if ! php -r '
        require "/var/www/html/config.core.php";
        require MODX_CORE_PATH . "model/modx/modx.class.php";
        $modx = new modX();
        $modx->initialize("mgr");
        $class = class_exists("MODX\\Revolution\\modSystemSetting") ? "MODX\\Revolution\\modSystemSetting" : "modSystemSetting";
        exit($modx->getCount($class, array("key" => "modalconsole_enable")) === 1 ? 0 : 1);
    '; then
        echo "modalConsole install failed" >&2
        exit 1
    fi
    echo "$MODX_VERSION" > "$marker"
fi

# Use the repository code instead of the installed copy, so edits are live.
if [ ! -d /extra/core/components/modalconsole ] || [ ! -d /extra/assets/components/modalconsole ]; then
    echo "The modalConsole component is missing in /extra" >&2
    exit 1
fi
rm -rf "$site/core/components/modalconsole" "$site/assets/components/modalconsole"
ln -sfn /extra/core/components/modalconsole "$site/core/components/modalconsole"
ln -sfn /extra/assets/components/modalconsole "$site/assets/components/modalconsole"

# Saved snippets must not land in the repository or in the read-only mount.
files="$site/core/components/modalconsole-dev-files"
mkdir -p "$files"
chown -R www-data:www-data "$files"
php -r '
    require "/var/www/html/config.core.php";
    require MODX_CORE_PATH . "model/modx/modx.class.php";
    $modx = new modX();
    $modx->initialize("mgr");
    $class = class_exists("MODX\\Revolution\\modSystemSetting") ? "MODX\\Revolution\\modSystemSetting" : "modSystemSetting";
    $setting = $modx->getObject($class, array("key" => "modalconsole_files_path"));
    if ($setting && $setting->get("value") !== "{core_path}components/modalconsole-dev-files/") {
        $setting->set("value", "{core_path}components/modalconsole-dev-files/");
        $setting->save();
        $modx->cacheManager->refresh();
    }
'

# Apache runs as www-data, the installer and the build as root.
chown -R www-data:www-data "$site/core/cache" "$site/core/packages" "$site/core/export" "$site/core/config" 2>/dev/null || true

exec "$@"
