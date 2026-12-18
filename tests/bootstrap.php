<?php
// xPDO is not loaded outside MODX; the history class needs the cache constant.
if (!class_exists('xPDO')) {
    class xPDO
    {
        const OPT_CACHE_KEY = 'cache_key';
    }
}

require_once __DIR__ . '/Support/StubCacheManager.php';
require_once dirname(__DIR__) . '/core/components/modalconsole/modalConsoleHistory.php';
