<?php
require_once dirname(dirname(__FILE__)) . '/modalConsoleHistory.php';

abstract class modalConsoleProcessor extends modProcessor
{
    public $permission = 'console';
    public $code;
    public $limit;
    /** @var  modalConsoleHistory $history History repository */
    protected $history;
    /** @var string Lexicon key of the last files path error */
    protected $filesPathError = '';

    public function checkPermissions()
    {
        if(!$this->modx->hasPermission($this->permission)){
            return  false;
        }
        return true;
    }

    public function initialize()
    {
        $this->code = (string)$this->getProperty('code', '');
        // A whole short-echo template expression: drop the closing tag as well.
        $shortEcho = false;
        if (substr_count($this->code, '?>') === 1 && preg_match('/^\s*<\?=.*\?>\s*$/s', $this->code)) {
            $this->code = preg_replace('/\?>\s*$/', '', $this->code, 1);
            $shortEcho = true;
        }
        // Only the leading tag: a later open tag may be part of a string or heredoc.
        $this->code = preg_replace('/^\s*<\?=\s*/', 'echo ', $this->code, 1);
        $this->code = preg_replace('/^\s*<\?(?:php\b)?\s*/i', '', $this->code, 1);
        $this->code = trim($this->code);
        // The removed closing tag used to terminate the echoed expression.
        if ($shortEcho && substr($this->code, -1) !== ';') {
            $this->code .= ';';
        }
        $this->limit = $this->getProperty('limit', $this->modx->getOption('modalconsole_history_limit', null, 20));
        if (!class_exists('modalConsoleHistory')) {
            $errormsg = 'Class "modalConsoleHistory" is not found!';
            $this->modx->log(1, $errormsg);
            return $errormsg;
        }
        $this->history = new modalConsoleHistory($this->modx->getCacheManager(), ['userFolder' => $this->getUserFolder('modal_console/'), 'limit'=> $this->limit]);

        return true;
    }

    public function response($success, $message = '', $data = [])
    {
        $result = [
            'success' => $success,
            'message' => $message,
        ];
        return json_encode(
            array_merge($result, $data),
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
        );
    }

    public function getUserFolder($prefix = '', $postfix = DIRECTORY_SEPARATOR)
    {
        return $prefix . md5('modalconsole' . $this->modx->user->id) . $postfix;
    }

    /**
     * Resolve the files path and optionally create it.
     *
     * MODX does not expand placeholders in system setting values, so
     * {core_path}, {base_path} and {assets_path} are replaced here.
     *
     * @param bool $create Create the directory when it does not exist.
     * @return string|false Real path with a trailing slash, or false.
     */
    public function getFilesPath($create = false)
    {
        $this->filesPathError = '';
        $default = '{core_path}components/modalconsole/files/';
        // User and user group settings override the system setting.
        $options = $this->modx->user ? $this->modx->user->getSettings() : array();
        // skipEmpty keeps an empty setting from turning into the filesystem root.
        $path = (string)$this->modx->getOption('modalconsole_files_path', $options, $default, true);
        if ($path === '') {
            $path = $default;
        }
        $path = str_replace(
            array('{core_path}', '{base_path}', '{assets_path}'),
            array(MODX_CORE_PATH, MODX_BASE_PATH, MODX_ASSETS_PATH),
            $path
        );
        $path = rtrim($path, '/\\') . DIRECTORY_SEPARATOR;

        if (!is_dir($path) && $create && !@mkdir($path, 0755, true)) {
            $this->filesPathError = 'modalconsole_err_path_nw';
            return false;
        }
        $realPath = realpath($path);
        if (!$realPath) {
            $this->filesPathError = 'modalconsole_err_path_nf';
            return false;
        }

        return $realPath . DIRECTORY_SEPARATOR;
    }
}