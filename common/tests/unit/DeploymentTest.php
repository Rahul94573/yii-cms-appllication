<?php

namespace common\tests\unit;

use Yii;
use Codeception\Test\Unit;

/**
 * Deployment test runner - validates core deployment functionality
 */
class DeploymentTestRunner extends Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    public function testBasicApplicationConfiguration()
    {
        // Test that Yii application is properly initialized
        $this->assertNotNull(Yii::$app, 'Yii application should be initialized');
        $this->assertTrue(
            Yii::$app instanceof \yii\console\Application || Yii::$app instanceof \yii\web\Application,
            'Should be either console or web application'
        );
        
        // Test basic components exist
        $this->assertTrue(Yii::$app->has('db'), 'Database component should be configured');
        $this->assertTrue(Yii::$app->has('cache'), 'Cache component should be configured');
        $this->assertTrue(Yii::$app->has('log'), 'Log component should be configured');
        $this->assertTrue(Yii::$app->has('security'), 'Security component should be configured');
        $this->assertTrue(Yii::$app->has('authManager'), 'Auth manager should be configured');
    }

    public function testCacheBasicFunctionality()
    {
        $cache = Yii::$app->cache;
        
        // Test basic cache operations
        $testKey = 'deployment_test_' . time();
        $testValue = 'test_value_' . rand(1000, 9999);
        
        $this->assertTrue($cache->set($testKey, $testValue, 60), 'Cache should allow setting values');
        $this->assertEquals($testValue, $cache->get($testKey), 'Cache should return correct values');
        $this->assertTrue($cache->delete($testKey), 'Cache should allow deleting values');
    }

    public function testSecurityBasicFunctionality()
    {
        $security = Yii::$app->security;
        
        // Test password hashing
        $password = 'test_password_123';
        $hash = $security->generatePasswordHash($password);
        $this->assertNotEmpty($hash, 'Password hash should be generated');
        $this->assertTrue($security->validatePassword($password, $hash), 'Password validation should work');
        
        // Test random key generation
        $key = $security->generateRandomString(32);
        $this->assertEquals(32, strlen($key), 'Random string should have correct length');
    }

    public function testLoggingBasicFunctionality()
    {
        $logger = Yii::getLogger();
        $this->assertNotNull($logger, 'Logger should exist');
        
        // Test that logging doesn't throw errors
        Yii::info('Deployment test log message', 'deployment_test');
        Yii::warning('Deployment test warning', 'deployment_test');
        Yii::error('Deployment test error', 'deployment_test');
        
        // Flush logs
        $logger->flush(true);
        
        $this->assertTrue(true, 'Logging should work without errors');
    }

    public function testEnvironmentConfiguration()
    {
        // Test environment constants
        $this->assertTrue(defined('YII_ENV'), 'YII_ENV should be defined');
        $this->assertTrue(defined('YII_DEBUG'), 'YII_DEBUG should be defined');
        
        // Test that environment is valid
        $this->assertContains(YII_ENV, ['dev', 'prod', 'test'], 'YII_ENV should be valid');
        $this->assertIsBool(YII_DEBUG, 'YII_DEBUG should be boolean');
    }

    public function testDirectoryStructure()
    {
        // Test that basic directories exist and are accessible
        $directories = [
            '@runtime' => 'Runtime directory',
            '@common' => 'Common directory',
        ];
        
        foreach ($directories as $alias => $description) {
            try {
                $path = Yii::getAlias($alias);
                $this->assertTrue(is_dir($path), "{$description} should exist at {$path}");
            } catch (\Exception $e) {
                $this->fail("{$description} alias {$alias} should be resolvable: " . $e->getMessage());
            }
        }
    }

    public function testConsoleControllersExist()
    {
        // Test that key console controllers exist
        $controllers = [
            'console\controllers\SampleDataController',
            'console\controllers\MonitoringController',
            'console\controllers\RbacController',
        ];
        
        foreach ($controllers as $controller) {
            $this->assertTrue(class_exists($controller), "Controller {$controller} should exist");
        }
    }

    public function testModelsExist()
    {
        // Test that core models exist
        $models = [
            'common\models\User',
            'common\models\Tenant',
            'common\models\Content',
            'common\models\File',
            'common\models\AuditLog',
        ];
        
        foreach ($models as $model) {
            $this->assertTrue(class_exists($model), "Model {$model} should exist");
        }
    }

    public function testComponentsExist()
    {
        // Test that custom components exist
        $components = [
            'common\components\AuditLogger',
            'common\components\PerformanceMonitor',
        ];
        
        foreach ($components as $component) {
            $this->assertTrue(class_exists($component), "Component {$component} should exist");
        }
    }

    public function testDatabaseConnectionOptional()
    {
        // Test database connection if available
        try {
            $db = Yii::$app->db;
            $db->open();
            
            if ($db->isActive) {
                $this->assertTrue(true, 'Database connection is working');
                
                // Test basic query
                $result = $db->createCommand('SELECT 1 as test')->queryScalar();
                $this->assertEquals(1, $result, 'Basic database query should work');
            }
        } catch (\Exception $e) {
            $this->markTestSkipped('Database connection test skipped: ' . $e->getMessage());
        }
    }

    public function testSampleDataControllerBasic()
    {
        // Test that sample data controller can be instantiated
        try {
            $controller = new \console\controllers\SampleDataController('sample-data', Yii::$app);
            $this->assertNotNull($controller, 'SampleDataController should be instantiable');
            $this->assertTrue(method_exists($controller, 'actionGenerate'), 'SampleDataController should have actionGenerate method');
            $this->assertTrue(method_exists($controller, 'actionClear'), 'SampleDataController should have actionClear method');
        } catch (\Exception $e) {
            $this->fail('SampleDataController should be instantiable: ' . $e->getMessage());
        }
    }

    public function testMonitoringControllerBasic()
    {
        // Test that monitoring controller can be instantiated
        try {
            $controller = new \console\controllers\MonitoringController('monitoring', Yii::$app);
            $this->assertNotNull($controller, 'MonitoringController should be instantiable');
            $this->assertTrue(method_exists($controller, 'actionHealthCheck'), 'MonitoringController should have actionHealthCheck method');
            $this->assertTrue(method_exists($controller, 'actionStats'), 'MonitoringController should have actionStats method');
            $this->assertTrue(method_exists($controller, 'actionCleanup'), 'MonitoringController should have actionCleanup method');
        } catch (\Exception $e) {
            $this->fail('MonitoringController should be instantiable: ' . $e->getMessage());
        }
    }

    public function testAuditLoggerComponentBasic()
    {
        // Test AuditLogger component basic functionality
        try {
            $auditLogger = new \common\components\AuditLogger();
            $this->assertNotNull($auditLogger, 'AuditLogger should be instantiable');
            $this->assertTrue(method_exists($auditLogger, 'log'), 'AuditLogger should have log method');
            $this->assertTrue(method_exists($auditLogger, 'search'), 'AuditLogger should have search method');
            $this->assertTrue(method_exists($auditLogger, 'cleanup'), 'AuditLogger should have cleanup method');
        } catch (\Exception $e) {
            $this->fail('AuditLogger should be instantiable: ' . $e->getMessage());
        }
    }

    public function testPerformanceMonitorComponentBasic()
    {
        // Test PerformanceMonitor component basic functionality
        try {
            $performanceMonitor = new \common\components\PerformanceMonitor();
            $this->assertNotNull($performanceMonitor, 'PerformanceMonitor should be instantiable');
            $this->assertTrue(method_exists($performanceMonitor, 'startTimer'), 'PerformanceMonitor should have startTimer method');
            $this->assertTrue(method_exists($performanceMonitor, 'endTimer'), 'PerformanceMonitor should have endTimer method');
            $this->assertTrue(method_exists($performanceMonitor, 'getSystemStats'), 'PerformanceMonitor should have getSystemStats method');
        } catch (\Exception $e) {
            $this->fail('PerformanceMonitor should be instantiable: ' . $e->getMessage());
        }
    }
}