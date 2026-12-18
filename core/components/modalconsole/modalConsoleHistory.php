<?php
/**
 * Legacy entry point: keeps the global class name for MODX 2 and old code.
 */
require_once __DIR__ . '/src/History.php';

if (!class_exists('modalConsoleHistory', false)) {
    class_alias('modalConsole\\History', 'modalConsoleHistory');
}
