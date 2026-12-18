<?php
require_once __DIR__ . '/console.class.php';

class modalConsoleLoadFileProcessor extends modalConsoleProcessor
{
    public function process()
    {
        $filename = trim($this->getProperty('file',''));

        if ($filename === ''
            || in_array($filename, array('.', '..'), true)
            || strpbrk($filename, "/\\") !== false
            || strpos($filename, "\0") !== false
        ) {
            return $this->failure($this->modx->lexicon('modalconsole_err_file_ns'));
        }
        if (!$path = $this->getFilesPath()) {
            return $this->failure($this->modx->lexicon('modalconsole_err_path_nf'));
        }

        $file = $path . $filename;

        if (!is_file($file)) {
            return $this->failure($this->modx->lexicon('modalconsole_err_file_nf'));
        }
        $code = @file_get_contents($file);
        if ($code === false) {
            return $this->failure($this->modx->lexicon('modalconsole_err_file_nf'));
        }

        return $this->success($code);
    }
}

return 'modalConsoleLoadFileProcessor';
