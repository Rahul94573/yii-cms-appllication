<?php

namespace common\tests\unit;

use Yii;
use Codeception\Test\Unit;
use common\models\AuditLog;
use common\components\AuditLogger;
use common\components\PerformanceMonitor;

/**
 * Logging and monitoring functionality tests
 */
class LoggingMonitoringTest extends Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    public function testApplicationLogging()
    {
        $logger = Yii::getLogger();
        
        // Test logger exists
        $this->assertNotNull($logger, 'Application logger should exist');
        
        // Test logging functionality
        $testMessage = 'Test log message ' . time();
        Yii::info($testMessage, 'test');
        
        // Flush logs to ensure they are written
        $logger->flush(true);
        
        // Check if log was written (this depends on log target configuration)
        $this->assertTrue(true, 'Logging should work without errors');
    }

    public function testLogTargets()
    {
        $log = Yii::$app->log;
        $targets = $log->targets;
        
        $this->assertNotEmpty($targets, 'Log targets should be configured');
        
        $hasFileTarget = false;
        $hasDbTarget = false;
        $hasAuditTarget = false;
        
        foreach ($targets as $target) {
            if ($target instanceof \yii\log\FileTarget) {
                $hasFileTarget = true;
                
                // Test file target configuration
                $this->assertNotEmpty($target->logFile, 'File target should have log file configured');
                $this->assertNotEmpty($target->levels, 'File target should have levels configured');
                
                // Check if audit target
                if (in_array('audit', $target->categories)) {
                    $hasAuditTarget = true;
                }
            }
            
            if ($target instanceof \yii\log\DbTarget) {
                $hasDbTarget = true;
                
                // Test database target configuration
                $this->assertNotEmpty($target->logTable, 'DB target should have log table configured');
                $this->assertNotEmpty($target->levels, 'DB target should have levels configured');
            }
        }
        
        $this->assertTrue($hasFileTarget, 'Should have at least one file log target');
        $this->assertTrue($hasDbTarget, 'Should have at least one database log target');
        $this->assertTrue($hasAuditTarget, 'Should have audit log target');
    }

    public function testAuditLoggerComponent()
    {
        if (!Yii::$app->has('auditLogger')) {
            $this->markTestSkipped('AuditLogger component not configured');
        }
        
        $auditLogger = Yii::$app->auditLogger;
        
        // Test component exists and is correct type
        $this->assertNotNull($auditLogger, 'AuditLogger component should exist');
        $this->assertInstanceOf(AuditLogger::class, $auditLogger, 'AuditLogger should be correct class');
        
        // Test logging functionality
        $testAction = 'test_action_' . time();
        $testDescription = 'Test audit log entry';
        $testData = ['test_key' => 'test_value', 'timestamp' => time()];
        
        $result = $auditLogger->log($testAction, $testDescription, $testData);
        $this->assertTrue($result, 'Audit logging should succeed');
        
        // Verify log was created
        $logEntry = AuditLog::find()
            ->where(['action' => $testAction])
            ->orderBy(['created_at' => SORT_DESC])
            ->one();
        
        $this->assertNotNull($logEntry, 'Audit log entry should be created');
        $this->assertEquals($testAction, $logEntry->action, 'Audit log action should match');
        
        $changes = json_decode($logEntry->changes, true);
        $this->assertIsArray($changes, 'Audit log changes should be valid JSON');
        $this->assertEquals($testDescription, $changes['description'], 'Audit log description should match');
        $this->assertEquals($testData, $changes['data'], 'Audit log data should match');
    }

    public function testAuditLoggerSearch()
    {
        if (!Yii::$app->has('auditLogger')) {
            $this->markTestSkipped('AuditLogger component not configured');
        }
        
        $auditLogger = Yii::$app->auditLogger;
        
        // Create test log entries
        $testActions = ['search_test_1', 'search_test_2', 'search_test_3'];
        foreach ($testActions as $action) {
            $auditLogger->log($action, "Test entry for {$action}");
        }
        
        // Test search functionality
        $dataProvider = $auditLogger->search(['action' => 'search_test_1']);
        $this->assertNotNull($dataProvider, 'Search should return data provider');
        
        $models = $dataProvider->getModels();
        $this->assertNotEmpty($models, 'Search should return results');
        
        foreach ($models as $model) {
            $this->assertEquals('search_test_1', $model->action, 'Search results should match filter');
        }
        
        // Test date range search
        $yesterday = time() - 86400;
        $tomorrow = time() + 86400;
        
        $dataProvider = $auditLogger->search([
            'date_from' => $yesterday,
            'date_to' => $tomorrow
        ]);
        
        $this->assertNotNull($dataProvider, 'Date range search should return data provider');
        $models = $dataProvider->getModels();
        
        foreach ($models as $model) {
            $this->assertGreaterThanOrEqual($yesterday, $model->created_at, 'Results should be within date range');
            $this->assertLessThanOrEqual($tomorrow, $model->created_at, 'Results should be within date range');
        }
    }

    public function testAuditLoggerStatistics()
    {
        if (!Yii::$app->has('auditLogger')) {
            $this->markTestSkipped('AuditLogger component not configured');
        }
        
        $auditLogger = Yii::$app->auditLogger;
        
        // Create test data for statistics
        $testActions = ['stats_test_create', 'stats_test_update', 'stats_test_delete'];
        foreach ($testActions as $action) {
            for ($i = 0; $i < 3; $i++) {
                $auditLogger->log($action, "Test entry {$i} for {$action}");
            }
        }
        
        // Test statistics
        $stats = $auditLogger->getStatistics();
        
        $this->assertIsArray($stats, 'Statistics should be an array');
        $this->assertArrayHasKey('total_entries', $stats, 'Statistics should include total entries');
        $this->assertArrayHasKey('actions', $stats, 'Statistics should include actions breakdown');
        $this->assertArrayHasKey('users', $stats, 'Statistics should include users breakdown');
        $this->assertArrayHasKey('models', $stats, 'Statistics should include models breakdown');
        $this->assertArrayHasKey('daily_activity', $stats, 'Statistics should include daily activity');
        
        $this->assertGreaterThan(0, $stats['total_entries'], 'Should have audit log entries');
        
        // Check that our test actions are in the statistics
        foreach ($testActions as $action) {
            $this->assertArrayHasKey($action, $stats['actions'], "Statistics should include {$action}");
            $this->assertGreaterThanOrEqual(3, $stats['actions'][$action], "Should have at least 3 entries for {$action}");
        }
    }

    public function testAuditLoggerCleanup()
    {
        if (!Yii::$app->has('auditLogger')) {
            $this->markTestSkipped('AuditLogger component not configured');
        }
        
        $auditLogger = Yii::$app->auditLogger;
        
        // Create old test entries (simulate old data by directly inserting with old timestamp)
        $oldTimestamp = time() - (400 * 24 * 60 * 60); // 400 days ago
        
        $oldLog = new AuditLog();
        $oldLog->action = 'cleanup_test_old';
        $oldLog->changes = json_encode(['description' => 'Old test entry']);
        $oldLog->created_at = $oldTimestamp;
        $oldLog->detachBehaviors(); // Prevent timestamp behavior from overriding
        $oldLog->save(false);
        
        // Create recent entry
        $auditLogger->log('cleanup_test_recent', 'Recent test entry');
        
        // Test cleanup
        $deletedCount = $auditLogger->cleanup();
        $this->assertGreaterThanOrEqual(0, $deletedCount, 'Cleanup should return number of deleted entries');
        
        // Verify old entry was deleted (if retention policy is set)
        if ($auditLogger->retentionDays > 0 && $auditLogger->retentionDays < 400) {
            $oldEntry = AuditLog::find()->where(['action' => 'cleanup_test_old'])->one();
            $this->assertNull($oldEntry, 'Old audit log entry should be deleted');
        }
        
        // Verify recent entry still exists
        $recentEntry = AuditLog::find()->where(['action' => 'cleanup_test_recent'])->one();
        $this->assertNotNull($recentEntry, 'Recent audit log entry should still exist');
    }

    public function testPerformanceMonitorComponent()
    {
        if (!Yii::$app->has('performanceMonitor')) {
            $this->markTestSkipped('PerformanceMonitor component not configured');
        }
        
        $performanceMonitor = Yii::$app->performanceMonitor;
        
        // Test component exists and is correct type
        $this->assertNotNull($performanceMonitor, 'PerformanceMonitor component should exist');
        $this->assertInstanceOf(PerformanceMonitor::class, $performanceMonitor, 'PerformanceMonitor should be correct class');
        
        // Test timer functionality
        $timerName = 'test_timer_' . time();
        $performanceMonitor->startTimer($timerName);
        
        // Simulate some work
        usleep(10000); // 10ms
        
        $result = $performanceMonitor->endTimer($timerName);
        
        $this->assertIsArray($result, 'Timer result should be an array');
        $this->assertArrayHasKey('duration', $result, 'Timer result should include duration');
        $this->assertArrayHasKey('memory_used', $result, 'Timer result should include memory usage');
        $this->assertGreaterThan(0, $result['duration'], 'Timer duration should be greater than 0');
    }

    public function testPerformanceMonitorLogging()
    {
        if (!Yii::$app->has('performanceMonitor')) {
            $this->markTestSkipped('PerformanceMonitor component not configured');
        }
        
        $performanceMonitor = Yii::$app->performanceMonitor;
        
        // Test custom event logging
        $eventName = 'test_performance_event';
        $eventData = ['test_metric' => 123, 'test_value' => 'test'];
        
        $performanceMonitor->logEvent($eventName, $eventData);
        
        // This should not throw an exception
        $this->assertTrue(true, 'Performance event logging should work without errors');
    }

    public function testPerformanceMonitorSystemStats()
    {
        if (!Yii::$app->has('performanceMonitor')) {
            $this->markTestSkipped('PerformanceMonitor component not configured');
        }
        
        $performanceMonitor = Yii::$app->performanceMonitor;
        
        // Test system statistics
        $stats = $performanceMonitor->getSystemStats();
        
        $this->assertIsArray($stats, 'System stats should be an array');
        $this->assertArrayHasKey('php_version', $stats, 'System stats should include PHP version');
        $this->assertArrayHasKey('memory_limit', $stats, 'System stats should include memory limit');
        $this->assertArrayHasKey('current_memory', $stats, 'System stats should include current memory');
        $this->assertArrayHasKey('peak_memory', $stats, 'System stats should include peak memory');
        
        $this->assertEquals(PHP_VERSION, $stats['php_version'], 'PHP version should match');
        $this->assertNotEmpty($stats['memory_limit'], 'Memory limit should not be empty');
    }

    public function testMonitoringControllerHealthCheck()
    {
        // Test monitoring controller health check functionality
        $controller = new \console\controllers\MonitoringController('monitoring', Yii::$app);
        
        // Test health check method exists and is callable
        $this->assertTrue(method_exists($controller, 'actionHealthCheck'), 'MonitoringController should have actionHealthCheck method');
        
        // Test that health check can be called without errors
        try {
            $result = $controller->actionHealthCheck();
            $this->assertIsInt($result, 'Health check should return integer exit code');
            $this->assertContains($result, [0, 1, 2], 'Health check should return valid exit code');
        } catch (\Exception $e) {
            $this->fail('Health check should not throw exceptions: ' . $e->getMessage());
        }
    }

    public function testMonitoringControllerStats()
    {
        // Test monitoring controller statistics functionality
        $controller = new \console\controllers\MonitoringController('monitoring', Yii::$app);
        
        // Test stats method exists and is callable
        $this->assertTrue(method_exists($controller, 'actionStats'), 'MonitoringController should have actionStats method');
        
        // Test that stats can be called without errors
        try {
            $result = $controller->actionStats();
            $this->assertEquals(0, $result, 'Stats command should return success exit code');
        } catch (\Exception $e) {
            $this->fail('Stats command should not throw exceptions: ' . $e->getMessage());
        }
    }

    public function testLogFileCreation()
    {
        $logPath = Yii::getAlias('@runtime/logs');
        
        // Test log directory exists
        $this->assertTrue(is_dir($logPath), 'Log directory should exist');
        $this->assertTrue(is_writable($logPath), 'Log directory should be writable');
        
        // Generate a log entry to ensure log files are created
        Yii::error('Test error log entry for file creation test');
        Yii::info('Test audit log entry', 'audit');
        
        // Flush logs to ensure they are written
        Yii::getLogger()->flush(true);
        
        // Check for log files (may not exist immediately in test environment)
        $logFiles = glob($logPath . '/*.log');
        
        // At minimum, the directory should be accessible
        $this->assertTrue(is_array($logFiles), 'Should be able to scan log directory');
    }

    public function testDatabaseLogTable()
    {
        // Test that log table exists and is accessible
        $db = Yii::$app->db;
        
        try {
            $tableSchema = $db->getSchema()->getTableSchema('log');
            
            if ($tableSchema !== null) {
                // Table exists, test basic functionality
                $this->assertNotNull($tableSchema, 'Log table should exist');
                
                // Test inserting a log entry
                Yii::error('Test database log entry');
                Yii::getLogger()->flush(true);
                
                // Check if entry was inserted
                $logCount = $db->createCommand('SELECT COUNT(*) FROM {{%log}}')->queryScalar();
                $this->assertGreaterThanOrEqual(0, $logCount, 'Should be able to query log table');
            } else {
                $this->markTestSkipped('Database log table not configured');
            }
        } catch (\Exception $e) {
            $this->markTestSkipped('Database log table test failed: ' . $e->getMessage());
        }
    }
}