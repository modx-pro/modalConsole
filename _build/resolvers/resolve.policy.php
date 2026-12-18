<?php
/**
 * Registers the console permission and grants it to the Administrator policy.
 *
 * @var modX $modx
 * @var array $options
 * @var xPDOTransport $transport
 */
if (empty($transport->xpdo)) {
    return false;
}

$modx =& $transport->xpdo;
$action = isset($options[$transport::PACKAGE_ACTION]) ? $options[$transport::PACKAGE_ACTION] : '';

$classes = array(
    'template' => class_exists('MODX\Revolution\modAccessPolicyTemplate')
        ? 'MODX\Revolution\modAccessPolicyTemplate'
        : 'modAccessPolicyTemplate',
    'permission' => class_exists('MODX\Revolution\modAccessPermission')
        ? 'MODX\Revolution\modAccessPermission'
        : 'modAccessPermission',
    'policy' => class_exists('MODX\Revolution\modAccessPolicy')
        ? 'MODX\Revolution\modAccessPolicy'
        : 'modAccessPolicy',
);

/**
 * Returns the policy data as an array, or null when the value is broken.
 */
$getPolicyData = function ($policy) use ($modx) {
    $data = $policy->get('data');
    if (!is_array($data) && is_string($data)) {
        $data = $modx->fromJSON($data);
    }
    return is_array($data) ? $data : null;
};

if ($action === $transport::ACTION_UNINSTALL) {
    $policy = $modx->getObject($classes['policy'], array('name' => 'Administrator'));
    if ($policy) {
        $data = $getPolicyData($policy);
        if (is_array($data) && array_key_exists('console', $data)) {
            unset($data['console']);
            $policy->set('data', $data);
            $policy->save();
        }
    }
    $template = $modx->getObject($classes['template'], array('name' => 'AdministratorTemplate'));
    if ($template) {
        $permission = $modx->getObject($classes['permission'], array(
            'template' => $template->get('id'),
            'name' => 'console',
        ));
        if ($permission) {
            $permission->remove();
        }
    }
    $modx->cacheManager->flushPermissions();
    return true;
}

if ($action !== $transport::ACTION_INSTALL && $action !== $transport::ACTION_UPGRADE) {
    return true;
}

$template = $modx->getObject($classes['template'], array('name' => 'AdministratorTemplate'));
if (!$template) {
    $modx->log($modx::LOG_LEVEL_WARN, 'modalConsole: AdministratorTemplate not found; grant the console permission manually');
    return true;
}

$permission = $modx->getObject($classes['permission'], array(
    'template' => $template->get('id'),
    'name' => 'console',
));
if (!$permission) {
    $permission = $modx->newObject($classes['permission']);
    $permission->fromArray(array(
        'template' => $template->get('id'),
        'name' => 'console',
        'description' => 'Run PHP code in the modal console',
        'value' => 1,
    ), '', true, true);
    if (!$permission->save()) {
        $modx->log($modx::LOG_LEVEL_ERROR, 'modalConsole: could not create the console permission');
        return false;
    }
}

$policy = $modx->getObject($classes['policy'], array('name' => 'Administrator'));
if (!$policy) {
    $modx->log($modx::LOG_LEVEL_WARN, 'modalConsole: Administrator policy not found; grant the console permission manually');
    return true;
}

$data = $getPolicyData($policy);
if ($data === null) {
    $modx->log($modx::LOG_LEVEL_ERROR, 'modalConsole: Administrator policy data is invalid; grant the console permission manually');
    return false;
}

if (empty($data['console'])) {
    $data['console'] = true;
    $policy->set('data', $data);
    if (!$policy->save()) {
        $modx->log($modx::LOG_LEVEL_ERROR, 'modalConsole: could not save the Administrator policy');
        return false;
    }
    // Logged-in users keep cached permissions until their session is refreshed.
    $modx->cacheManager->flushPermissions();
}

return true;
