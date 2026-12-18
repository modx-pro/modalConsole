<?php
if ($modx->context->key != 'mgr' || !$modx->getOption('modalconsole_enable', null, true)) return;

switch ($modx->event->name) {
    case 'OnManagerPageBeforeRender':
        $assetsUrl = $modx->getOption('modalconsole_assets_url', null, $modx->getOption('assets_url') . 'components/modalconsole/');
        if ($modx->hasPermission('console')) {
            $modx->controller->addLexiconTopic('modalconsole:default');
            // MODX does not expand placeholders in system setting values.
            $replace = array(
                '{assets_url}' => MODX_ASSETS_URL,
                '{base_url}' => MODX_BASE_URL,
                '{manager_url}' => MODX_MANAGER_URL,
                '{core_path}' => MODX_CORE_PATH,
                '{assets_path}' => MODX_ASSETS_PATH,
                '{base_path}' => MODX_BASE_PATH,
            );
            $assetsUrl = str_replace(array_keys($replace), array_values($replace), $assetsUrl);

            // The old cssFile/jsFile names were never registered, but could exist
            // as manual overrides; only use them when the new setting is absent.
            $css = $modx->getOption('modalconsole_cssUrl', null, null);
            if ($css === null) {
                $css = $modx->getOption('modalconsole_cssFile', null, $assetsUrl.'css/mgr/modalconsole.css');
            }
            $css = trim(str_replace(array_keys($replace), array_values($replace), (string)$css));
            if ($css !== '') {
                $modx->controller->addCss(htmlspecialchars($css, ENT_QUOTES, 'UTF-8'));
            }

            $js = $modx->getOption('modalconsole_jsUrl', null, null);
            if ($js === null) {
                $js = $modx->getOption('modalconsole_jsFile', null, $assetsUrl.'js/mgr/modalconsole.js');
            }
            $js = trim(str_replace(array_keys($replace), array_values($replace), (string)$js));
            if ($js !== '') {
                $modx->controller->addJavascript(htmlspecialchars($js, ENT_QUOTES, 'UTF-8'));
                // The inline config needs modalConsole from the JS file above.
                $config = array(
                    'connectorUrl' => $assetsUrl.'connector.php',
                    'limit' => (int)$modx->getOption('modalconsole_history_limit', null, 20),
                );
                $modx->controller->addHtml("<script>modalConsole.config = {$modx->toJSON($config)} </script>");
            }
        }
        break;
}