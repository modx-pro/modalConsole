<?php
// __FILE__ resolves symlinks, so a symlinked component would point outside the
// MODX web root. Check the document root as well.
$rootCandidates = array(
    dirname(dirname(dirname(dirname(__FILE__)))),
    dirname(dirname(dirname(dirname(dirname(__FILE__))))),
);
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $rootCandidates[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
}
$configCore = null;
foreach (array_unique($rootCandidates) as $root) {
    if ($root !== '' && file_exists($root . '/config.core.php')) {
        $configCore = $root . '/config.core.php';
        break;
    }
}
if ($configCore !== null) {
    /** @noinspection PhpIncludeInspection */
    require_once $configCore;
} else {
    /** @noinspection PhpIncludeInspection */
    require_once dirname(dirname(dirname(dirname(__FILE__)))) . '/config.core.php';
}
/** @noinspection PhpIncludeInspection */
require_once MODX_CORE_PATH . 'config/' . MODX_CONFIG_KEY . '.inc.php';
/** @noinspection PhpIncludeInspection */
require_once MODX_CONNECTORS_PATH . 'index.php';
$modx->lexicon->load('modalconsole:default');

// handle request
$corePath = $modx->getOption('modalconsole_core_path', null, $modx->getOption('core_path') . 'components/modalconsole/');
$path = $corePath . 'processors/';
/** @var modConnectorRequest $request */
$modx->request->handleRequest(array(
	'processors_path' => $path,
	'location' => '',
));