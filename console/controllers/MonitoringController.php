<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use common\models\AuditLog;
use common\models\Tenant;
use common\models\User;
use common\models\Content;
use common\models\File;

/**
 * Monitoring and maintenance controller
 */
class MonitoringController extends Controller
{
    /**
     * Run system health checks
     */
    public function actionHealthCheck()
    {
        $this->stdout("Running system health checks...\n");
        
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'filesystem' => $this->checkFilesystem(),
            'audit_logs' => $this->checkAuditLogs(),
            'performance' => $this->checkPerformance(),
        ];
        
        $allPassed = true;
        foreach ($checks as $check => $result) {
            $status = $result['status'] === 'ok' ? '✓' : '✗';
            $this->stdout("{$status} {$check}: {$result['message']}\n");
            
            if ($result['status'] !== 'ok') {
                $allPassed = false;
            }
        }
        
        if ($allPassed) {
            $this->stdout("\nAll health checks passed!\n");
            return ExitCode::OK;
        } else {
            $this->stderr("\nSome health checks failed. Please review the issues above.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
    
    /**
     * Clean up old logs and temporary files
     */
    public function actionCleanup()
    {
        $this->stdout("Starting cleanup process...\n");
        
        // Clean up audit logs
        $auditLogger = Yii::$app->auditLogger;
        $deletedAuditLogs = $auditLogger->cleanup();
        $this->stdout("Cleaned up {$deletedAuditLogs} old audit log entries.\n");
        
        // Clean up application logs
        $this->cleanupApplicationLogs();
        
        // Clean up temporary files
        $this->cleanupTempFiles();
        
        // Clean up cache
        $this->cleanupCache();
        
        $this->stdout("Cleanup process completed.\n");
        
        return ExitCode::OK;
    }
    
    /**
     * Generate system statistics report
     */
    public function actionStats()
    {
        $this->stdout("Generating system statistics...\n\n");
        
        // Database statistics
        $this->stdout("=== Database Statistics ===\n");
        $this->stdout("Tenants: " . Tenant::find()->count() . "\n");
        $this->stdout("Users: " . User::find()->count() . "\n");
        $this->stdout("Content items: " . Content::find()->count() . "\n");
        $this->stdout("Files: " . File::find()->count() . "\n");
        $this->stdout("Audit logs: " . AuditLog::find()->count() . "\n\n");
        
        // Tenant statistics
        $this->stdout("=== Tenant Statistics ===\n");
        $tenants = Tenant::find()->all();
        foreach ($tenants as $tenant) {
            $userCount = User::find()->where(['tenant_id' => $tenant->id])->count();
            $contentCount = Content::find()->where(['tenant_id' => $tenant->id])->count();
            $fileCount = File::find()->where(['tenant_id' => $tenant->id])->count();
            
            $this->stdout("{$tenant->name}:\n");
            $this->stdout("  Users: {$userCount}\n");
            $this->stdout("  Content: {$contentCount}\n");
            $this->stdout("  Files: {$fileCount}\n");
        }
        $this->stdout("\n");
        
        // System performance
        $this->stdout("=== System Performance ===\n");
        $this->stdout("PHP Version: " . PHP_VERSION . "\n");
        $this->stdout("Memory Usage: " . $this->formatBytes(memory_get_usage(true)) . "\n");
        $this->stdout("Peak Memory: " . $this->formatBytes(memory_get_peak_usage(true)) . "\n");
        
        // Disk usage
        $uploadPath = Yii::getAlias('@uploads');
        if (is_dir($uploadPath)) {
            $this->stdout("Upload Directory Size: " . $this->formatBytes($this->getDirectorySize($uploadPath)) . "\n");
            $this->stdout("Free Disk Space: " . $this->formatBytes(disk_free_space($uploadPath)) . "\n");
        }
        
        return ExitCode::OK;
    }
    
    /**
     * Monitor for suspicious activity
     */
    public function actionSecurityCheck()
    {
        $this->stdout("Running security checks...\n");
        
        $auditLogger = Yii::$app->auditLogger;
        $stats = $auditLogger->getAuditStats(null, 1); // Last 24 hours
        
        $issues = [];
        
        // Check for suspicious activity
        if (!empty($stats['suspicious_activity'])) {
            foreach ($stats['suspicious_activity'] as $activity) {
                $issues[] = "Suspicious activity detected: {$activity['type']} from IP {$activity['ip_address']} ({$activity['count']} attempts)";
            }
        }
        
        // Check for unusual login patterns
        $failedLogins = isset($stats['events_by_action']['login_failed']) ? $stats['events_by_action']['login_failed'] : 0;
        if ($failedLogins > 50) {
            $issues[] = "High number of failed login attempts: {$failedLogins}";
        }
        
        // Check for bulk operations
        $bulkOperations = AuditLog::find()
            ->where(['like', 'changes', 'bulk_operation'])
            ->andWhere(['>=', 'created_at', time() - 86400])
            ->count();
        
        if ($bulkOperations > 10) {
            $issues[] = "High number of bulk operations: {$bulkOperations}";
        }
        
        if (empty($issues)) {
            $this->stdout("No security issues detected.\n");
            return ExitCode::OK;
        } else {
            $this->stderr("Security issues detected:\n");
            foreach ($issues as $issue) {
                $this->stderr("- {$issue}\n");
            }
            return ExitCode::DATAERR;
        }
    }
    
    /**
     * Check database connectivity and performance
     * @return array
     */
    protected function checkDatabase()
    {
        try {
            $startTime = microtime(true);
            Yii::$app->db->open();
            $connectionTime = microtime(true) - $startTime;
            
            $queryStartTime = microtime(true);
            $result = Yii::$app->db->createCommand('SELECT 1')->queryScalar();
            $queryTime = microtime(true) - $queryStartTime;
            
            if ($connectionTime > 1.0) {
                return ['status' => 'warning', 'message' => 'Slow database connection (' . round($connectionTime * 1000, 2) . 'ms)'];
            }
            
            if ($queryTime > 0.5) {
                return ['status' => 'warning', 'message' => 'Slow database query (' . round($queryTime * 1000, 2) . 'ms)'];
            }
            
            return ['status' => 'ok', 'message' => 'Database connection healthy'];
            
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check cache functionality
     * @return array
     */
    protected function checkCache()
    {
        try {
            $cache = Yii::$app->cache;
            $testKey = 'health_check_' . time();
            $testValue = 'test_value';
            
            $cache->set($testKey, $testValue, 60);
            $result = $cache->get($testKey);
            $cache->delete($testKey);
            
            if ($result === $testValue) {
                return ['status' => 'ok', 'message' => 'Cache is working properly'];
            } else {
                return ['status' => 'error', 'message' => 'Cache read/write test failed'];
            }
            
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Cache error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check filesystem permissions and space
     * @return array
     */
    protected function checkFilesystem()
    {
        $uploadPath = Yii::getAlias('@uploads');
        $runtimePath = Yii::getAlias('@runtime');
        
        if (!is_writable($uploadPath)) {
            return ['status' => 'error', 'message' => 'Upload directory is not writable'];
        }
        
        if (!is_writable($runtimePath)) {
            return ['status' => 'error', 'message' => 'Runtime directory is not writable'];
        }
        
        $freeSpace = disk_free_space($uploadPath);
        if ($freeSpace < 100 * 1024 * 1024) { // Less than 100MB
            return ['status' => 'warning', 'message' => 'Low disk space: ' . $this->formatBytes($freeSpace)];
        }
        
        return ['status' => 'ok', 'message' => 'Filesystem is healthy'];
    }
    
    /**
     * Check audit log health
     * @return array
     */
    protected function checkAuditLogs()
    {
        $totalLogs = AuditLog::find()->count();
        $recentLogs = AuditLog::find()->where(['>=', 'created_at', time() - 86400])->count();
        
        if ($totalLogs > 1000000) { // More than 1M logs
            return ['status' => 'warning', 'message' => 'Large number of audit logs (' . number_format($totalLogs) . '), consider cleanup'];
        }
        
        return ['status' => 'ok', 'message' => "Audit logs healthy ({$totalLogs} total, {$recentLogs} in last 24h)"];
    }
    
    /**
     * Check system performance
     * @return array
     */
    protected function checkPerformance()
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        
        if ($memoryLimit > 0 && $memoryUsage > ($memoryLimit * 0.8)) {
            return ['status' => 'warning', 'message' => 'High memory usage: ' . $this->formatBytes($memoryUsage)];
        }
        
        return ['status' => 'ok', 'message' => 'Performance metrics normal'];
    }
    
    /**
     * Clean up application logs
     */
    protected function cleanupApplicationLogs()
    {
        $logPath = Yii::getAlias('@runtime/logs');
        $cutoffTime = time() - (30 * 24 * 3600); // 30 days
        
        if (!is_dir($logPath)) {
            return;
        }
        
        $files = glob($logPath . '/*.log');
        $deletedCount = 0;
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                if (unlink($file)) {
                    $deletedCount++;
                }
            }
        }
        
        if ($deletedCount > 0) {
            $this->stdout("Cleaned up {$deletedCount} old log files.\n");
        }
    }
    
    /**
     * Clean up temporary files
     */
    protected function cleanupTempFiles()
    {
        $tempPath = Yii::getAlias('@runtime/temp');
        
        if (!is_dir($tempPath)) {
            return;
        }
        
        $files = glob($tempPath . '/*');
        $deletedCount = 0;
        
        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < time() - 3600) { // 1 hour old
                if (unlink($file)) {
                    $deletedCount++;
                }
            }
        }
        
        if ($deletedCount > 0) {
            $this->stdout("Cleaned up {$deletedCount} temporary files.\n");
        }
    }
    
    /**
     * Clean up cache
     */
    protected function cleanupCache()
    {
        try {
            Yii::$app->cache->flush();
            $this->stdout("Cache cleared.\n");
        } catch (\Exception $e) {
            $this->stderr("Failed to clear cache: " . $e->getMessage() . "\n");
        }
    }
    
    /**
     * Get directory size recursively
     * @param string $directory
     * @return int
     */
    protected function getDirectorySize($directory)
    {
        $size = 0;
        
        if (!is_dir($directory)) {
            return 0;
        }
        
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        
        return $size;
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
     * Parse memory limit string to bytes
     * @param string $limit
     * @return int
     */
    protected function parseMemoryLimit($limit)
    {
        if ($limit === '-1') {
            return -1;
        }
        
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;
        
        switch ($last) {
            case 'g':
                $limit *= 1024;
            case 'm':
                $limit *= 1024;
            case 'k':
                $limit *= 1024;
        }
        
        return $limit;
    }
}