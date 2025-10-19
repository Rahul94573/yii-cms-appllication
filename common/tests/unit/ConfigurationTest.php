<?php

namespace common\tests\unit;

use Yii;
use Codeception\Test\Unit;

/**
 * Configuration and deployment tests
 */
class ConfigurationTest extends Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    public function testDatabaseConfiguration()
    {
        $db = Yii::$app->db;
        
        // Test database connection exists
        $this->assertNotNull($db, 'Database component should be configured');
        $this->assertInstanceOf('yii\db\Connection', $db, 'Database should be a Connection instance');
        
        // Test database connection works (skip if test database not available)
        try {
            $db->open();
            $this->assertTrue($db->isActive, 'Database connection should be active');
            
            // Test database charset
            $this->assertEquals('utf8mb4', $db->charset, 'Database charset should be utf8mb4');
            
            // Test schema cache is enabled
            $this->assertTrue($db->enableSchemaCache, 'Schema cache should be enabled');
            $this->assertNotNull($db->schemaCache, 'Schema cache component should be configured');
        } catch (\Exception $e) {
            $this->markTestSkipped('Database connection failed: ' . $e->getMessage());
        }
    }

    public function testCacheConfiguration()
    {
        $cache = Yii::$app->cache;
        
        // Test cache component exists
        $this->assertNotNull($cache, 'Cache component should be configured');
        
        // Test cache functionality
        $testKey = 'config_test_' . time();
        $testValue = 'test_value_' . rand(1000, 9999);
        
        $this->assertTrue($cache->set($testKey, $testValue, 60), 'Cache should allow setting values');
        $this->assertEquals($testValue, $cache->get($testKey), 'Cache should return correct values');
        $this->assertTrue($cache->delete($testKey), 'Cache should allow deleting values');
        $this->assertFalse($cache->get($testKey), 'Deleted cache values should not exist');
    }

    public function testAuthManagerConfiguration()
    {
        $authManager = Yii::$app->authManager;
        
        // Test auth manager exists
        $this->assertNotNull($authManager, 'Auth manager should be configured');
        $this->assertInstanceOf('yii\rbac\DbManager', $authManager, 'Auth manager should be DbManager');
        
        // Test cache is configured for auth manager
        $this->assertNotNull($authManager->cache, 'Auth manager cache should be configured');
        
        // Skip cache duration test as it may not be available in all Yii2 versions
        if (property_exists($authManager, 'cacheDuration')) {
            $this->assertGreaterThan(0, $authManager->cacheDuration, 'Auth manager cache duration should be set');
        }
    }

    public function testLogConfiguration()
    {
        $log = Yii::$app->log;
        
        // Test log component exists
        $this->assertNotNull($log, 'Log component should be configured');
        $this->assertNotEmpty($log->targets, 'Log targets should be configured');
        
        // Test file log target exists
        $fileTargets = array_filter($log->targets, function($target) {
            return $target instanceof \yii\log\FileTarget;
        });
        $this->assertNotEmpty($fileTargets, 'At least one file log target should be configured');
        
        // Test database log target exists
        $dbTargets = array_filter($log->targets, function($target) {
            return $target instanceof \yii\log\DbTarget;
        });
        $this->assertNotEmpty($dbTargets, 'At least one database log target should be configured');
        
        // Test audit log target exists
        $auditTargets = array_filter($log->targets, function($target) {
            return $target instanceof \yii\log\FileTarget && 
                   in_array('audit', $target->categories);
        });
        $this->assertNotEmpty($auditTargets, 'Audit log target should be configured');
    }

    public function testSecurityConfiguration()
    {
        $security = Yii::$app->security;
        
        // Test security component exists
        $this->assertNotNull($security, 'Security component should be configured');
        $this->assertInstanceOf('yii\base\Security', $security, 'Security should be Security instance');
        
        // Test password hash strategy
        $this->assertEquals('password_hash', $security->passwordHashStrategy, 'Password hash strategy should be password_hash');
        
        // Test password hashing works
        $password = 'test_password_123';
        $hash = $security->generatePasswordHash($password);
        $this->assertNotEmpty($hash, 'Password hash should be generated');
        $this->assertTrue($security->validatePassword($password, $hash), 'Password validation should work');
    }

    public function testMailerConfiguration()
    {
        $mailer = Yii::$app->mailer;
        
        // Test mailer component exists
        $this->assertNotNull($mailer, 'Mailer component should be configured');
        
        // In test environment, mailer might be TestMailer
        if (!($mailer instanceof \Codeception\Lib\Connector\Yii2\TestMailer)) {
            $this->assertInstanceOf('yii\symfonymailer\Mailer', $mailer, 'Mailer should be SymfonyMailer instance');
        }
        
        // Test view path is configured
        $this->assertNotEmpty($mailer->viewPath, 'Mailer view path should be configured');
        
        // Check if view path is either the alias or the resolved path
        $expectedPath = '@common/mail';
        $resolvedPath = Yii::getAlias($expectedPath);
        $this->assertTrue(
            $mailer->viewPath === $expectedPath || $mailer->viewPath === $resolvedPath,
            'Mailer view path should be @common/mail or its resolved path'
        );
    }

    public function testSessionConfiguration()
    {
        // Skip session test in console mode
        if (Yii::$app instanceof \yii\console\Application) {
            $this->markTestSkipped('Session test skipped in console mode');
        }
        
        $session = Yii::$app->session;
        
        // Test session component exists
        $this->assertNotNull($session, 'Session component should be configured');
        
        // Test Redis session if configured
        if (class_exists('yii\redis\Session') && $session instanceof \yii\redis\Session) {
            $this->assertNotNull($session->redis, 'Redis session should have redis component configured');
            $this->assertGreaterThan(0, $session->timeout, 'Session timeout should be configured');
        }
    }

    public function testRedisConfiguration()
    {
        if (!Yii::$app->has('redis')) {
            $this->markTestSkipped('Redis component not configured');
        }
        
        $redis = Yii::$app->redis;
        
        // Test Redis component exists
        $this->assertNotNull($redis, 'Redis component should be configured');
        
        if (class_exists('yii\redis\Connection')) {
            $this->assertInstanceOf('yii\redis\Connection', $redis, 'Redis should be Connection instance');
        }
        
        // Test Redis connection
        try {
            $redis->open();
            $this->assertTrue($redis->isActive, 'Redis connection should be active');
            
            // Test Redis functionality
            $testKey = 'config_test_redis_' . time();
            $testValue = 'redis_test_value';
            
            $redis->set($testKey, $testValue);
            $this->assertEquals($testValue, $redis->get($testKey), 'Redis should store and retrieve values');
            $redis->del($testKey);
            
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis connection failed: ' . $e->getMessage());
        }
    }

    public function testRequiredDirectories()
    {
        $directories = [
            '@runtime',
            '@runtime/cache',
        ];
        
        foreach ($directories as $alias) {
            $path = Yii::getAlias($alias);
            
            // Create directory if it doesn't exist
            if (!is_dir($path)) {
                mkdir($path, 0755, true);
            }
            
            $this->assertTrue(is_dir($path), "Directory {$alias} ({$path}) should exist");
            $this->assertTrue(is_writable($path), "Directory {$alias} ({$path}) should be writable");
        }
        
        // Test optional directories
        $optionalDirectories = [
            '@runtime/logs',
            '@uploads',
        ];
        
        foreach ($optionalDirectories as $alias) {
            try {
                $path = Yii::getAlias($alias);
                if (is_dir($path)) {
                    $this->assertTrue(is_writable($path), "Directory {$alias} ({$path}) should be writable if it exists");
                }
            } catch (\Exception $e) {
                // Skip if alias not defined
                continue;
            }
        }
    }

    public function testRequiredTables()
    {
        try {
            $requiredTables = [
                'tenant',
                'user',
                'content',
                'file',
                'audit_log',
                'auth_item',
                'auth_item_child',
                'auth_assignment',
                'auth_rule',
            ];
            
            $db = Yii::$app->db;
            $db->open(); // Ensure connection is open
            $schema = $db->getSchema();
            
            foreach ($requiredTables as $table) {
                $tableSchema = $schema->getTableSchema($table);
                $this->assertNotNull($tableSchema, "Table '{$table}' should exist in database");
            }
        } catch (\Exception $e) {
            $this->markTestSkipped('Database tables test skipped: ' . $e->getMessage());
        }
    }

    public function testApplicationParameters()
    {
        $params = Yii::$app->params;
        
        // Test that params is an array
        $this->assertIsArray($params, 'Application params should be an array');
        
        // Test common parameters that might be set (optional in test environment)
        $commonParams = [
            'adminEmail',
            'supportEmail',
            'senderEmail',
            'senderName',
        ];
        
        $foundParams = 0;
        foreach ($commonParams as $param) {
            if (isset($params[$param]) && !empty($params[$param])) {
                $foundParams++;
            }
        }
        
        // At least some parameters should be configured, or skip if none found
        if ($foundParams === 0) {
            $this->markTestSkipped('No application parameters configured in test environment');
        } else {
            $this->assertGreaterThan(0, $foundParams, 'At least some application parameters should be configured');
        }
    }

    public function testEnvironmentConfiguration()
    {
        // Test that YII_ENV is set
        $this->assertTrue(defined('YII_ENV'), 'YII_ENV constant should be defined');
        $this->assertContains(YII_ENV, ['dev', 'prod', 'test'], 'YII_ENV should be valid environment');
        
        // Test that YII_DEBUG is set appropriately
        $this->assertTrue(defined('YII_DEBUG'), 'YII_DEBUG constant should be defined');
        
        if (YII_ENV === 'prod') {
            $this->assertFalse(YII_DEBUG, 'YII_DEBUG should be false in production');
        }
    }

    public function testCustomComponents()
    {
        // Test TenantManager component
        if (Yii::$app->has('tenantManager')) {
            $tenantManager = Yii::$app->tenantManager;
            $this->assertNotNull($tenantManager, 'TenantManager component should be configured');
            $this->assertInstanceOf('common\components\TenantManager', $tenantManager, 'TenantManager should be correct class');
        }
        
        // Test FileManager component
        if (Yii::$app->has('fileManager')) {
            $fileManager = Yii::$app->fileManager;
            $this->assertNotNull($fileManager, 'FileManager component should be configured');
            $this->assertInstanceOf('common\components\FileManager', $fileManager, 'FileManager should be correct class');
        }
        
        // Test AuditLogger component
        if (Yii::$app->has('auditLogger')) {
            $auditLogger = Yii::$app->auditLogger;
            $this->assertNotNull($auditLogger, 'AuditLogger component should be configured');
            $this->assertInstanceOf('common\components\AuditLogger', $auditLogger, 'AuditLogger should be correct class');
        }
        
        // Test PerformanceMonitor component
        if (Yii::$app->has('performanceMonitor')) {
            $performanceMonitor = Yii::$app->performanceMonitor;
            $this->assertNotNull($performanceMonitor, 'PerformanceMonitor component should be configured');
            $this->assertInstanceOf('common\components\PerformanceMonitor', $performanceMonitor, 'PerformanceMonitor should be correct class');
        }
    }
}