<?php

namespace common\components;

use Yii;
use yii\base\Component;
use yii\base\Event;
use yii\web\Application;
use yii\web\Response;

/**
 * Performance monitoring component
 */
class PerformanceMonitor extends Component
{
    /**
     * @var float Request start time
     */
    private $startTime;

    /**
     * @var int Memory usage at start
     */
    private $startMemory;

    /**
     * @var array Performance metrics
     */
    private $metrics = [];

    /**
     * @var bool Whether to log slow queries
     */
    public $logSlowQueries = true;

    /**
     * @var float Slow query threshold in seconds
     */
    public $slowQueryThreshold = 1.0;

    /**
     * @var bool Whether to log slow requests
     */
    public $logSlowRequests = true;

    /**
     * @var float Slow request threshold in seconds
     */
    public $slowRequestThreshold = 2.0;

    /**
     * @var bool Whether to monitor memory usage
     */
    public $monitorMemory = true;

    /**
     * @var int Memory usage threshold in bytes
     */
    public $memoryThreshold = 50 * 1024 * 1024; // 50MB

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // Register event handlers
        Event::on(Application::class, Application::EVENT_BEFORE_REQUEST, [$this, 'onBeforeRequest']);
        Event::on(Application::class, Application::EVENT_AFTER_REQUEST, [$this, 'onAfterRequest']);

        // Note: Query monitoring will be handled through database profiling
        // Enable profiling in your database configuration to monitor slow queries
    }

    /**
     * Handle before request event
     * @param Event $event
     */
    public function onBeforeRequest($event)
    {
        $this->startTime = microtime(true);
        $this->startMemory = memory_get_usage(true);

        // Log request start
        Yii::info([
            'event' => 'request_start',
            'url' => Yii::$app->request->getUrl(),
            'method' => Yii::$app->request->getMethod(),
            'ip' => Yii::$app->request->getUserIP(),
            'user_agent' => Yii::$app->request->getUserAgent(),
            'timestamp' => time(),
        ], 'performance');
    }

    /**
     * Handle after request event
     * @param Event $event
     */
    public function onAfterRequest($event)
    {
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);

        $duration = $endTime - $this->startTime;
        $memoryUsed = $endMemory - $this->startMemory;
        $peakMemory = memory_get_peak_usage(true);

        $this->metrics = [
            'duration' => $duration,
            'memory_used' => $memoryUsed,
            'peak_memory' => $peakMemory,
            'response_code' => Yii::$app->response->statusCode,
        ];

        // Log performance metrics
        $logData = [
            'event' => 'request_end',
            'url' => Yii::$app->request->getUrl(),
            'method' => Yii::$app->request->getMethod(),
            'duration' => round($duration * 1000, 2), // milliseconds
            'memory_used' => $this->formatBytes($memoryUsed),
            'peak_memory' => $this->formatBytes($peakMemory),
            'response_code' => Yii::$app->response->statusCode,
            'timestamp' => time(),
        ];

        // Log slow requests
        if ($this->logSlowRequests && $duration > $this->slowRequestThreshold) {
            Yii::warning($logData, 'performance.slow_request');
        } else {
            Yii::info($logData, 'performance');
        }

        // Log high memory usage
        if ($this->monitorMemory && $peakMemory > $this->memoryThreshold) {
            Yii::warning([
                'event' => 'high_memory_usage',
                'peak_memory' => $this->formatBytes($peakMemory),
                'threshold' => $this->formatBytes($this->memoryThreshold),
                'url' => Yii::$app->request->getUrl(),
                'timestamp' => time(),
            ], 'performance.memory');
        }

        // Check for slow queries
        $this->checkSlowQueries();
    }

    /**
     * Check for slow queries in the profiler data
     */
    public function checkSlowQueries()
    {
        if (!$this->logSlowQueries) {
            return;
        }

        $profiler = Yii::getLogger()->profiler ?? null;
        if (!$profiler) {
            return;
        }

        foreach ($profiler->getMessages() as $message) {
            if (isset($message[1]) && $message[1] === 'yii\db\Command::query') {
                $duration = $message[3] - $message[2]; // end - start
                if ($duration > $this->slowQueryThreshold) {
                    Yii::warning([
                        'event' => 'slow_query',
                        'sql' => $message[0] ?? 'Unknown query',
                        'duration' => round($duration * 1000, 2), // milliseconds
                        'timestamp' => time(),
                    ], 'performance.slow_query');
                }
            }
        }
    }

    /**
     * Get current request metrics
     * @return array
     */
    public function getMetrics()
    {
        return $this->metrics;
    }

    /**
     * Start a custom timer
     * @param string $name
     */
    public function startTimer($name)
    {
        $this->metrics['timers'][$name] = [
            'start' => microtime(true),
            'memory_start' => memory_get_usage(true),
        ];
    }

    /**
     * End a custom timer
     * @param string $name
     * @return array|null
     */
    public function endTimer($name)
    {
        if (!isset($this->metrics['timers'][$name])) {
            return null;
        }

        $timer = $this->metrics['timers'][$name];
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);

        $result = [
            'duration' => $endTime - $timer['start'],
            'memory_used' => $endMemory - $timer['memory_start'],
        ];

        $this->metrics['timers'][$name] = array_merge($timer, $result);

        return $result;
    }

    /**
     * Log a custom performance event
     * @param string $event
     * @param array $data
     */
    public function logEvent($event, array $data = [])
    {
        $logData = array_merge([
            'event' => $event,
            'timestamp' => time(),
            'memory_usage' => $this->formatBytes(memory_get_usage(true)),
        ], $data);

        Yii::info($logData, 'performance.custom');
    }

    /**
     * Get system performance statistics
     * @return array
     */
    public function getSystemStats()
    {
        return [
            'php_version' => PHP_VERSION,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'current_memory' => $this->formatBytes(memory_get_usage(true)),
            'peak_memory' => $this->formatBytes(memory_get_peak_usage(true)),
            'load_average' => $this->getLoadAverage(),
        ];
    }

    /**
     * Format bytes to human readable format
     * @param int $bytes
     * @return string
     */
    protected function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Get system load average
     * @return array|string
     */
    protected function getLoadAverage()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'N/A (Windows)';
        }

        try {
            $load = sys_getloadavg();
            return $load ? [
                '1min' => round($load[0], 2),
                '5min' => round($load[1], 2),
                '15min' => round($load[2], 2),
            ] : 'Unknown';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
}
