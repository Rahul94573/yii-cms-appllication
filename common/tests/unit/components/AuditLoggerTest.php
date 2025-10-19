<?php

namespace common\tests\unit\components;

use Yii;
use common\models\Tenant;
use common\models\User;
use common\models\AuditLog;
use common\fixtures\UserFixture;

/**
 * AuditLogger component test
 */
class AuditLoggerTest extends \Codeception\Test\Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    /**
     * @return array
     */
    public function _fixtures()
    {
        return [
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'user.php'
            ]
        ];
    }

    protected function _before()
    {
        // Create test tenant
        $tenant = new Tenant([
            'name' => 'Test Tenant',
            'domain' => 'test.local',
            'status' => 1
        ]);
        $tenant->save();

        // Set tenant context
        if (Yii::$app->has('tenantManager')) {
            Yii::$app->tenantManager->setTenant($tenant);
        }

        // Clear existing audit logs
        AuditLog::deleteAll();
    }

    public function testAuditLoggerComponentExists()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        verify('AuditLogger component should be available')
            ->true(Yii::$app->has('auditLogger'));
    }

    public function testLogAction()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;
        $tenant = Tenant::findOne(['name' => 'Test Tenant']);

        if (method_exists($auditLogger, 'log')) {
            $result = $auditLogger->log([
                'action' => 'test_action',
                'model_class' => 'TestModel',
                'model_id' => 123,
                'changes' => ['field' => 'value']
            ]);

            verify('Log method should return success')
                ->true($result);

            // Verify log was created
            $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
            verify('Audit log should be created')
                ->notNull($auditLog);
            verify('Action should be recorded correctly')
                ->equals($auditLog->action, 'test_action');
            verify('Model class should be recorded')
                ->equals($auditLog->model_class, 'TestModel');
            verify('Model ID should be recorded')
                ->equals($auditLog->model_id, 123);
            verify('Should be associated with current tenant')
                ->equals($auditLog->tenant_id, $tenant->id);
        }
    }

    public function testLogWithUserContext()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;
        $user = User::findOne(['username' => 'bayer.hudson']);

        if ($user) {
            Yii::$app->user->login($user);
        }

        if (method_exists($auditLogger, 'log')) {
            $auditLogger->log([
                'action' => 'user_action',
                'model_class' => 'TestModel',
                'model_id' => 456
            ]);

            $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
            
            if ($user) {
                verify('User ID should be captured')
                    ->equals($auditLog->user_id, $user->id);
            }
        }
    }

    public function testLogWithIpAndUserAgent()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;

        // Mock request data
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
        $_SERVER['HTTP_USER_AGENT'] = 'Test Browser 1.0';

        if (method_exists($auditLogger, 'log')) {
            $auditLogger->log([
                'action' => 'ip_test',
                'model_class' => 'TestModel',
                'model_id' => 789
            ]);

            $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
            
            verify('IP address should be captured')
                ->equals($auditLog->ip_address, '192.168.1.100');
            verify('User agent should be captured')
                ->equals($auditLog->user_agent, 'Test Browser 1.0');
        }
    }

    public function testSearchAuditLogs()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;
        $tenant = Tenant::findOne(['name' => 'Test Tenant']);

        // Create test audit logs
        $log1 = new AuditLog([
            'tenant_id' => $tenant->id,
            'action' => 'create',
            'model_class' => 'Content',
            'model_id' => 1,
            'created_at' => time() - 3600 // 1 hour ago
        ]);
        $log1->save();

        $log2 = new AuditLog([
            'tenant_id' => $tenant->id,
            'action' => 'update',
            'model_class' => 'Content',
            'model_id' => 1,
            'created_at' => time() - 1800 // 30 minutes ago
        ]);
        $log2->save();

        $log3 = new AuditLog([
            'tenant_id' => $tenant->id,
            'action' => 'delete',
            'model_class' => 'User',
            'model_id' => 2,
            'created_at' => time() - 900 // 15 minutes ago
        ]);
        $log3->save();

        if (method_exists($auditLogger, 'search')) {
            // Search by action
            $createLogs = $auditLogger->search(['action' => 'create']);
            verify('Should find create actions')
                ->count($createLogs, 1);

            // Search by model class
            $contentLogs = $auditLogger->search(['model_class' => 'Content']);
            verify('Should find Content model logs')
                ->count($contentLogs, 2);

            // Search by date range
            $recentLogs = $auditLogger->search([
                'date_from' => time() - 2000,
                'date_to' => time()
            ]);
            verify('Should find logs in date range')
                ->greaterThan(count($recentLogs), 0);
        }
    }

    public function testExportAuditLogs()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;
        $tenant = Tenant::findOne(['name' => 'Test Tenant']);

        // Create test audit log
        $log = new AuditLog([
            'tenant_id' => $tenant->id,
            'action' => 'export_test',
            'model_class' => 'TestModel',
            'model_id' => 999,
            'created_at' => time()
        ]);
        $log->save();

        if (method_exists($auditLogger, 'export')) {
            $exportData = $auditLogger->export(['format' => 'array']);
            
            verify('Export should return data')
                ->notEmpty($exportData);
            verify('Export should contain audit logs')
                ->greaterThan(count($exportData), 0);

            // Check if CSV export works
            if (method_exists($auditLogger, 'exportToCsv')) {
                $csvData = $auditLogger->exportToCsv();
                verify('CSV export should return string')
                    ->string($csvData);
                verify('CSV should contain headers')
                    ->contains($csvData, 'action');
            }
        }
    }

    public function testTenantIsolationInAuditLogger()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;
        $tenant1 = Tenant::findOne(['name' => 'Test Tenant']);

        // Create another tenant
        $tenant2 = new Tenant([
            'name' => 'Other Tenant',
            'domain' => 'other.test',
            'status' => 1
        ]);
        $tenant2->save();

        // Create logs for both tenants
        $log1 = new AuditLog([
            'tenant_id' => $tenant1->id,
            'action' => 'tenant1_action',
            'model_class' => 'TestModel',
            'model_id' => 1,
            'created_at' => time()
        ]);
        $log1->save();

        $log2 = new AuditLog([
            'tenant_id' => $tenant2->id,
            'action' => 'tenant2_action',
            'model_class' => 'TestModel',
            'model_id' => 2,
            'created_at' => time()
        ]);
        $log2->save();

        if (method_exists($auditLogger, 'search')) {
            // Should only return logs for current tenant
            $logs = $auditLogger->search([]);
            
            verify('Should only return current tenant logs')
                ->count($logs, 1);
            verify('Returned log should belong to current tenant')
                ->equals($logs[0]->tenant_id, $tenant1->id);
        }
    }

    public function testLogValidation()
    {
        // Skip if AuditLogger not implemented yet
        if (!class_exists('common\components\AuditLogger')) {
            $this->markTestSkipped('AuditLogger component not implemented yet');
        }

        $auditLogger = Yii::$app->auditLogger;

        if (method_exists($auditLogger, 'log')) {
            // Test with missing required fields
            $result = $auditLogger->log([]);
            verify('Should handle missing required fields')
                ->false($result);

            // Test with invalid data
            $result = $auditLogger->log([
                'action' => '', // Empty action
                'model_class' => 'TestModel'
            ]);
            verify('Should validate required fields')
                ->false($result);
        }
    }
}