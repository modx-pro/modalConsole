#!/usr/bin/env bash
# Prepares a MODX dev site with modalConsole from the mounted repository.
set -euo pipefail

site="/var/www/html"

# Wait for the database.
until php -r 'exit(@fsockopen(getenv("DB_HOST"), 3306) ? 0 : 1);'; do
    echo "Waiting for ${DB_HOST}..."
    sleep 2
done

if [ ! -f "$site/config.core.php" ]; then
    echo "Installing MODX ${MODX_VERSION}..."
    bash /extra/_build/ci/modx-download.sh "$MODX_VERSION" "$site"
    MODX_ROOT="$site" \
    DB_HOST="$DB_HOST" DB_NAME="$DB_NAME" DB_USER="$DB_USER" DB_PASSWORD="$DB_PASSWORD" \
    MODX_ADMIN_USER="$MODX_ADMIN_USER" MODX_ADMIN_PASSWORD="$MODX_ADMIN_PASSWORD" \
    MODX_HTTP_HOST="$MODX_HTTP_HOST" \
        bash /extra/_build/ci/modx-setup.sh
fi

if [ ! -f "$site/.modalconsole-installed" ]; then
    echo "Installing modalConsole from /extra..."
    rm -rf /tmp/mc-src
    cp -a /extra /tmp/mc-src
    sed -i "s/define('PKG_AUTO_INSTALL', false);/define('PKG_AUTO_INSTALL', true);/" /tmp/mc-src/_build/build.config.php
    php -r '$_SERVER["MODX_BASE_PATH"] = "/var/www/html/"; chdir("/tmp/mc-src/_build"); require "build.transport.php";'
    touch "$site/.modalconsole-installed"
fi

# Use the repository code instead of the installed copy, so edits are live.
rm -rf "$site/core/components/modalconsole" "$site/assets/components/modalconsole"
ln -s /extra/core/components/modalconsole "$site/core/components/modalconsole"
ln -s /extra/assets/components/modalconsole "$site/assets/components/modalconsole"

exec "$@"
