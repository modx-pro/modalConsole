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

if ($action !== $transport::ACTION_INSTALL && $action !== $transport::ACTION_UPGRADE) {
    return true;
}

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

$template = $modx->getObject($classes['template'], array('name' => 'AdministratorTemplate'));
if (!$template) {
    $modx->log($modx::LOG_LEVEL_ERROR, 'modalConsole: AdministratorTemplate not found');
    return false;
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
if ($policy) {
    $data = $policy->get('data');
    if (!is_array($data)) {
        $data = array();
    }
    if (empty($data['console'])) {
        $data['console'] = true;
        $policy->set('data', $data);
        $policy->save();
    }
}

return true;
