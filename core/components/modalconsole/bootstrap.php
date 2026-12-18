<?php
/**
 * MODX 3 runs this file for the modalconsole namespace on every request.
 * MODX 2 does not, so the legacy require_once loading stays in place there.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $namespace
 */

$modx::getLoader()->addPsr4('modalConsole\\', $namespace['path'] . 'src/');
