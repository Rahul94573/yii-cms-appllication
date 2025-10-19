<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\Tenant;
use common\models\User;
use common\models\Content;
use common\models\File;
use common\models\AuditLog;

/**
 * Health check controller for system monitoring
 */
class HealthController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET'],
                    'detailed' => ['GET'],
                    'database' => ['GET'],
                    'cache' => ['GET'],
                    'storage' => ['GET'],
                ],
            ],
        ];
    }

    /**
     * Basic health check endpoint
     * @return array
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $status = 'healthy';
        $checks = [];
        
        // Database check
        try {
            Yii::$app->db->open();
            $checks['database'] = 'ok';
        } catch (\Exception $e) {
            $checks['database'] = 'error';
            $status = 'unhealthy';
        }
        
        // Cache check
        try {
            $cache = Yii::$app->cache;
            $testKey = 'health_check_' . time();
            $cache->set($testKey, 'test', 10);
            $result = $cache->get($testKey);
            $checks['cache'] = ($result === 'test') ? 'ok' : 'error';
            $cache->delete($testKey);
        } catch (\Exception $e) {
            $checks['cache'] = 'error';
            $status = 'unhealthy';
        }
        
        // File system check
        try {
            $uploadPath = Yii::getAlias('@uploads');
            $checks['filesystem'] = is_writable($uploadPath) ? 'ok' : 'error';
            if ($checks['filesystem'] === 'error') {
                $status = 'unhealthy';
            }
        } catch (\Exception $e) {
            $checks['filesystem'] = 'error';
            $status = 'unhealthy';
        }
        
        return [
            'status' => $status,
            'timestamp' => date('c'),
            'version' => '1.0.0',
            'checks' => $checks,
        ];
    }
    
    /**
     * Detailed health check with system metrics
     * @return array
     */
    public function actionDetailed()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $basic = $this->actionIndex();
        
        // Add detailed metrics
        $metrics = [
            'system' => [
                'php_version' => PHP_VERSION,
                'yii_version' => Yii::getVersion(),
                'memory_usage' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true),
                'uptime' => $this->getSystemUptime(),
            ],
            'database' => $this->getDatabaseMetrics(),
            'application' => $this->getApplicationMetrics(),
            'performance' => $this->getPerformanceMetrics(),
        ];
        
        return array_merge($basic, ['metrics' => $metrics]);
    }
    
    /**
     * Database-specific health check
     * @return array
     */
    public function actionDatabase()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        try {
            $db = Yii::$app->db;
            $startTime = microtime(true);
            
            // Test connection
            $db->open();
            $connectionTime = microtime(true) - $startTime;
            
            // Test query performance
            $queryStartTime = microtime(true);
            $result = $db->createCommand('SELECT 1')->queryScalar();
            $queryTime = microtime(true) - $queryStartTime;
            
            // Get database info
            $dbInfo = $db->createCommand('SELECT VERSION() as version')->queryOne();
            
            return [
                'status' => 'ok',
                'connection_time' => round($connectionTime * 1000, 2) . 'ms',
                'query_time' => round($queryTime * 1000, 2) . 'ms',
                'database_version' => $dbInfo['version'] ?? 'unknown',
                'active_connections' => $this->getActiveConnections(),
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * Cache-specific health check
     * @return array
     */
    public function actionCache()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        try {
            $cache = Yii::$app->cache;
            $testData = ['test' => 'data', 'timestamp' => time()];
            $testKey = 'health_check_detailed_' . time();
            
            // Test write performance
            $writeStartTime = microtime(true);
            $cache->set($testKey, $testData, 60);
            $writeTime = microtime(true) - $writeStartTime;
            
            // Test read performance
            $readStartTime = microtime(true);
            $result = $cache->get($testKey);
            $readTime = microtime(true) - $readStartTime;
            
            // Cleanup
            $cache->delete($testKey);
            
            return [
                'status' => 'ok',
                'write_time' => round($writeTime * 1000, 2) . 'ms',
                'read_time' => round($readTime * 1000, 2) . 'ms',
                'data_integrity' => ($result === $testData) ? 'ok' : 'error',
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * Storage-specific health check
     * @return array
     */
    public function actionStorage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        try {
            $uploadPath = Yii::getAlias('@uploads');
            $runtimePath = Yii::getAlias('@runtime');
            
            return [
                'status' => 'ok',
                'upload_directory' => [
                    'path' => $uploadPath,
                    'writable' => is_writable($uploadPath),
                    'free_space' => $this->formatBytes(disk_free_space($uploadPath)),
                    'total_space' => $this->formatBytes(disk_total_space($uploadPath)),
                ],
                'runtime_directory' => [
                    'path' => $runtimePath,
                    'writable' => is_writable($runtimePath),
                    'free_space' => $this->formatBytes(disk_free_space($runtimePath)),
                ],
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * Get database metrics
     * @return array
     */
    protected function getDatabaseMetrics()
    {
        try {
            $db = Yii::$app->db;
            
            return [
                'tenant_count' => Tenant::find()->count(),
                'user_count' => User::find()->count(),
                'content_count' => Content::find()->count(),
                'file_count' => File::find()->count(),
                'audit_log_count' => AuditLog::find()->count(),
                'connection_pool' => $this->getConnectionPoolInfo(),
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Get application metrics
     * @return array
     */
    protected function getApplicationMetrics()
    {
        return [
            'active_sessions' => $this->getActiveSessionCount(),
            'cache_hit_rate' => $this->getCacheHitRate(),
            'error_rate' => $this->getErrorRate(),
            'response_time' => $this->getAverageResponseTime(),
        ];
    }
    
    /**
     * Get performance metrics
     * @return array
     */
    protected function getPerformanceMetrics()
    {
        return [
            'cpu_usage' => $this->getCpuUsage(),
            'memory_usage' => [
                'current' => $this->formatBytes(memory_get_usage(true)),
                'peak' => $this->formatBytes(memory_get_peak_usage(true)),
                'limit' => ini_get('memory_limit'),
            ],
            'load_average' => $this->getLoadAverage(),
        ];
    }
    
    /**
     * Get system uptime
     * @return string
     */
    protected function getSystemUptime()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'N/A (Windows)';
        }
        
        try {
            $uptime = shell_exec('uptime -p');
            return trim($uptime ?: 'Unknown');
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
    
    /**
     * Get active database connections
     * @return int
     */
    protected function getActiveConnections()
    {
        try {
            $result = Yii::$app->db->createCommand('SHOW STATUS LIKE "Threads_connected"')->queryOne();
            return (int) ($result['Value'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * Get connection pool information
     * @return array
     */
    protected function getConnectionPoolInfo()
    {
        try {
            $status = Yii::$app->db->createCommand('SHOW STATUS LIKE "Threads%"')->queryAll();
            $info = [];
            foreach ($status as $row) {
                $info[strtolower($row['Variable_name'])] = $row['Value'];
            }
            return $info;
        } catch (\Exception $e) {
            return [];
        }
    }
    
    /**
     * Get active session count (placeholder)
     * @return int
     */
    protected function getActiveSessionCount()
    {
        // This would need to be implemented based on session storage
        return 0;
    }
    
    /**
     * Get cache hit rate (placeholder)
     * @return float
     */
    protected function getCacheHitRate()
    {
        // This would need to be implemented based on cache implementation
        return 0.0;
    }
    
    /**
     * Get error rate (placeholder)
     * @return float
     */
    protected function getErrorRate()
    {
        // This would need to be implemented based on log analysis
        return 0.0;
    }
    
    /**
     * Get average response time (placeholder)
     * @return float
     */
    protected function getAverageResponseTime()
    {
        // This would need to be implemented based on performance monitoring
        return 0.0;
    }
    
    /**
     * Get CPU usage (placeholder)
     * @return string
     */
    protected function getCpuUsage()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'N/A (Windows)';
        }
        
        try {
            $load = sys_getloadavg();
            return $load ? round($load[0], 2) . '%' : 'Unknown';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
    
    /**
     * Get load average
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
}