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
        $output = $this->appendResult($output, $result);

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
        $totalTime = $this->getDiff($this->time);
        $sqlTime = $this->getDiff($this->queryTime);

        $result = [
            "queries" => $this->getDiff($this->queries),
            "time" => sprintf(
                '%s / %s / %s',
                $this->formatTime($sqlTime),
                $this->formatTime(abs($totalTime - $sqlTime)),
                $this->formatTime($totalTime)
            ),
            // Absolute values: the peak already includes the MODX bootstrap,
            // so a difference of two peaks is almost always zero.
            "memory" => sprintf(
                '%s / %s',
                $this->formatMemory($this->memory['after']),
                $this->formatMemory($this->memoryPeak['after'])
            ),
        ];
        return $result;
    }

    protected function getDiff($prop)
    {
        return $prop['after'] - $prop['before'];
    }

    /**
     * Locale independent number formatting (PHP 7.4 casts floats by locale).
     */
    protected function formatNumber($value, $decimals)
    {
        return rtrim(rtrim(sprintf('%.' . $decimals . 'F', $value), '0'), '.');
    }

    /**
     * Appends a return value to the output, separated from previous text.
     */
    protected function appendResult($output, $result)
    {
        if ($result === null) {
            return $output;
        }
        if (is_bool($result)) {
            $text = $result ? 'true' : 'false';
        } elseif (is_float($result)) {
            // Casting a float to string depends on the locale on PHP 7.4.
            $text = $this->formatNumber($result, 14);
        } elseif (is_scalar($result)) {
            $text = (string)$result;
        } else {
            $text = print_r($result, true);
        }
        if ($text === '') {
            return $output;
        }
        if ($output !== '' && substr($output, -1) !== "\n") {
            $output .= "\n";
        }
        return $output . $text;
    }

    protected function formatMemory($bytes)
    {
        $sign = $bytes < 0 ? '-' : '';
        $bytes = abs((int)$bytes);
        if ($bytes < 1024) {
            return $sign . $bytes . ' B';
        }
        $kb = round($bytes / 1024, 1);
        if ($kb < 1024) {
            return $sign . $this->formatNumber($kb, 1) . ' KB';
        }
        return $sign . $this->formatNumber($bytes / 1048576, 2) . ' MB';
    }

    protected function formatTime($seconds)
    {
        $seconds = (float)$seconds;
        $ms = round($seconds * 1000, 1);
        if (abs($ms) < 1000) {
            return $this->formatNumber($ms, 1) . ' ms';
        }
        return $this->formatNumber($seconds, 3) . ' s';
    }
}

return 'modalConsoleExecProcessor';
