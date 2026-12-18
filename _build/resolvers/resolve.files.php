<?php
/**
 * Creates the default files directory used by the console.
 *
 * @var modX $modx
 * @var array $options
 * @var xPDOTransport $transport
 */
$success = true;

if ($transport->xpdo) {
    $modx =& $transport->xpdo;
    $action = isset($options[$transport::PACKAGE_ACTION]) ? $options[$transport::PACKAGE_ACTION] : '';

    switch ($action) {
        case $transport::ACTION_INSTALL:
        case $transport::ACTION_UPGRADE:
            // System settings are installed before this resolver, but they
            // are not in $modx->config yet, so read the value from the object.
            $settingClass = class_exists('MODX\Revolution\modSystemSetting')
                ? 'MODX\Revolution\modSystemSetting'
                : 'modSystemSetting';
            $path = '{core_path}components/modalconsole/files/';
            if ($setting = $modx->getObject($settingClass, array('key' => 'modalconsole_files_path'))) {
                $path = $setting->get('value');
            }
            $path = str_replace(
                array('{core_path}', '{base_path}', '{assets_path}'),
                array(MODX_CORE_PATH, MODX_BASE_PATH, MODX_ASSETS_PATH),
                (string)$path
            );
            $path = rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
            if (!is_dir($path) && !@mkdir($path, 0755, true)) {
                $modx->log($modx::LOG_LEVEL_ERROR, 'modalConsole: could not create files path ' . $path);
                $success = false;
            }
            if (is_dir($path) && !file_exists($path . 'index.html')) {
                @file_put_contents($path . 'index.html', '');
            }
            break;

        case $transport::ACTION_UNINSTALL:
            $path = MODX_CORE_PATH . 'components/modalconsole/files/';
            // Keep the directory if it still contains user snippets.
            if (is_dir($path) && count(scandir($path)) === 2) {
                @rmdir($path);
            }
            break;
    }
}

return $success;
