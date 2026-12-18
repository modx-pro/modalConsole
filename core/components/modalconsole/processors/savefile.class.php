<?php
require_once __DIR__ . '/console.class.php';

class modalConsoleSaveFileProcessor extends modalConsoleProcessor
{
    public function process()
    {
        $code = trim($this->getProperty('code',''));
        $fileName = basename(trim($this->getProperty('filename','')), '.php');

        if (empty($fileName)) {
            return $this->failure($this->modx->lexicon('modalconsole_err_file_ns'));
        }
        if (!$path = $this->getFilesPath(true)) {
            return $this->failure($this->modx->lexicon($this->filesPathError ?: 'modalconsole_err_path_nf'));
        }
        if (!is_writable($path)) {
            return $this->failure($this->modx->lexicon('modalconsole_err_path_nw'));
        }
        $file = $path . $fileName . '.php';
        $overwrite = (bool)$this->getProperty('overwrite', false);

        if (file_exists($file) && !$overwrite) {
            // Not an error: the JS asks for confirmation and retries with overwrite=1.
            return $this->success(
                $this->modx->lexicon('modalconsole_err_file_exists'),
                ['exists' => true, 'filename' => $fileName]
            );
        }
        if (file_put_contents($file, $code, LOCK_EX) === false) {
            return $this->failure($this->modx->lexicon('modalconsole_err_save_file'));
        }

        return $this->success($this->modx->lexicon('modalconsole_saved'), ['filename' => $fileName]);
    }
}

return 'modalConsoleSaveFileProcessor';
