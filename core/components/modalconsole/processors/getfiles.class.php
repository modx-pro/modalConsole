<?php
require_once __DIR__ . '/console.class.php';

class modalConsoleGetFilesProcessor extends modalConsoleProcessor
{
    public function process()
    {
        if (!$path = $this->getFilesPath(true)) {
            return $this->failure($this->modx->lexicon($this->filesPathError ?: 'modalconsole_err_path_nf'));
        }

        $files = array();
        foreach ((array)glob($path . '*.php') as $file) {
            if (is_file($file)) {
                $files[] = array('filename' => basename($file));
            }
        }

        return $this->outputArray($files);
    }
}

return 'modalConsoleGetFilesProcessor';
