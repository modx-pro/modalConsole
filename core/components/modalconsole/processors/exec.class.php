<?php
require_once __DIR__ . '/console.class.php';
require_once __DIR__ . '/../functions/function.php';

class modalConsoleExecProcessor extends modalConsoleProcessor
{
    protected $queries = [];
    protected $queryTime = [];
    protected $memory = [];
    protected $memoryPeak = [];
    protected $time = [];

    public function process()
    {
        $level = ob_get_level();
        ob_start();
        $this->snapshot('before');

        $result = null;
        $error = null;
        $warnings = array();
        $evalDone = false;
        $sanitize = function ($message) {
            return str_replace(
                array(MODX_BASE_PATH, MODX_CORE_PATH, MODX_ASSETS_PATH),
                array('{base_path}', '{core_path}', '{assets_path}'),
                (string)$message
            );
        };

        // Fatal errors are not catchable, so return valid JSON from shutdown.
        register_shutdown_function(function () use (&$evalDone, $level, $sanitize) {
            if ($evalDone) {
                return;
            }
            $last = error_get_last();
            $fatal = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR);
            if (!$last || !in_array($last['type'], $fatal, true)) {
                return;
            }
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            echo json_encode(
                array('success' => false, 'message' => $sanitize($last['message'])),
                JSON_INVALID_UTF8_SUBSTITUTE
            );
        });

        $errorHandler = function ($errno, $errstr) use (&$warnings) {
            // Keep @ and error_reporting() semantics.
            if (!(error_reporting() & $errno)) {
                return false;
            }
            $warnings[] = $errstr;
            return true;
        };
        $previousHandler = set_error_handler($errorHandler);
        // The shutdown handler returns the fatal error as JSON instead.
        $displayErrors = (bool)ini_get('display_errors');
        ini_set('display_errors', '0');
        try {
            $result = modalConsoleEval($this->modx, $this->code);
        } catch (\Throwable $e) {
            if ($e instanceof \CompileError) {
                $error = $e->getMessage() . ' (line ' . $e->getLine() . ')';
            } elseif ($e->getMessage() !== '') {
                $error = $e->getMessage();
            } else {
                $error = get_class($e);
            }
        } finally {
            ini_set('display_errors', $displayErrors ? '1' : '0');
            // Unwind handlers installed by the executed code, then remove ours.
            $guard = 0;
            while ($guard++ < 10) {
                $current = set_error_handler(function () {
                    return false;
                });
                restore_error_handler();
                if ($current === $errorHandler) {
                    restore_error_handler();
                    break;
                }
                if ($current === $previousHandler) {
                    break;
                }
                restore_error_handler();
            }
            $evalDone = true;
        }

        $this->snapshot('after');
        // Close every buffer the executed code left open, ours included.
        $output = '';
        while (ob_get_level() > $level) {
            $chunk = ob_get_clean();
            if ($chunk !== false) {
                $output = $chunk . $output;
            }
        }
        if (!empty($warnings)) {
            $warnings = array_map($sanitize, $warnings);
            $output .= ($output !== '' ? "\n" : '') . implode("\n", $warnings);
        }
        // A false return value is a valid result, not an error.
        if (is_string($result) && $result !== '') {
            $output .= $result;
        }

        if ($this->history && $this->getProperty('save', false)) {
            $this->history->addItem(md5($this->code), $this->code)->save();
        }

        $data = array(
            'output' => $output,
            'keys' => $this->history ? $this->history->getKeys() : array(),
            'profile' => $this->prepareResult(),
        );

        if ($error !== null) {
            return $this->response(false, $sanitize($error), $data);
        }

        return $this->response(true, '', $data);
    }

    public function snapshot($key)
    {
        $this->queries[$key] = isset($this->modx->executedQueries) ? $this->modx->executedQueries : 0;
        $this->queryTime[$key] = $this->modx->queryTime;
        $this->memoryPeak[$key] = memory_get_peak_usage(true);
        $this->memory[$key] = memory_get_usage(true);
        $this->time[$key] = microtime(true);
    }

    public function prepareResult()
    {
        $totalTime = round($this->getDiff($this->time), 3);
        $sqlTime = $this->getDiff($this->queryTime);

        $result = [
            "queries" => $this->getDiff($this->queries),
            //"SQL time" => sprintf("%2.3f s", $sqlTime),
            "time" => sprintf("%2.3f s / %2.3f s / %2.3f s", $sqlTime, abs($totalTime - $sqlTime), $totalTime),
//            "totaltime" => sprintf("%2.3f s", $totalTime),
            "memory" => sprintf("%2.3f MB / %2.3f MB", $this->getDiffMemory($this->memory), $this->getDiffMemory($this->memoryPeak)),
        ];
        return $result;
    }

    protected function getDiff($prop)
    {
        return $prop['after'] - $prop['before'];
    }

    protected function getDiffMemory($prop)
    {
        return round(($prop['after'] - $prop['before']) / 1048576, 2);
    }
}

return 'modalConsoleExecProcessor';
