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
            $default = '{core_path}components/modalconsole/files/';
            $path = $default;
            if ($setting = $modx->getObject($settingClass, array('key' => 'modalconsole_files_path'))) {
                $path = trim((string)$setting->get('value')) !== '' ? $setting->get('value') : $default;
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
    }
}

return $success;
