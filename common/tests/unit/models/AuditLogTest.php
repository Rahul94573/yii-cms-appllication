<?php

namespace common\tests\unit\models;

use Yii;
use common\models\AuditLog;
use common\models\Tenant;
use common\models\User;
use common\models\Content;
use common\fixtures\AuditLogFixture;
use common\fixtures\TenantFixture;
use common\fixtures\UserFixture;
use common\fixtures\ContentFixture;

/**
 * AuditLog model test
 */
class AuditLogTest extends \Codeception\Test\Unit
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
            'tenant' => [
                'class' => TenantFixture::class,
                'dataFile' => codecept_data_dir() . 'tenant.php'
            ],
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'user.php'
            ],
            'content' => [
                'class' => ContentFixture::class,
                'dataFile' => codecept_data_dir() . 'content.php'
            ],
            'audit_log' => [
                'class' => AuditLogFixture::class,
                'dataFile' => codecept_data_dir() . 'audit_log.php'
            ]
        ];
    }

    public function testValidation()
    {
        $log = new AuditLog();
        
        // Test required fields
        verify($log->validate())->false();
        verify($log->errors)->arrayHasKey('action');
        
        // Test valid log
        $log->action = AuditLog::ACTION_LOGIN;
        verify($log->validate())->true();
    }

    public function testActionValidation()
    {
        $log = new AuditLog();
        
        // Test invalid action
        $log->action = 'invalid_action';
        verify($log->validate())->false();
        verify($log->errors)->arrayHasKey('action');
        
        // Test valid actions
        $validActions = AuditLog::getActions();
        foreach ($validActions as $action) {
            $log->action = $action;
            verify($log->validate())->true();
        }
    }

    public function testTenantValidation()
    {
        $log = new AuditLog();
        $log->action = AuditLog::ACTION_LOGIN;
        
        // Test invalid tenant_id
        $log->tenant_id = 999;
        verify($log->validate())->false();
        verify($log->errors)->arrayHasKey('tenant_id');
        
        // Test valid tenant_id
        $log->tenant_id = 1;
        verify($log->validate())->true();
        
        // Test null tenant_id (should be valid for system-level actions)
        $log->tenant_id = null;
        verify($log->validate())->true();
    }

    public function testUserValidation()
    {
        $log = new AuditLog();
        $log->action = AuditLog::ACTION_LOGIN;
        
        // Test invalid user_id
        $log->user_id = 999;
        verify($log->validate())->false();
        verify($log->errors)->arrayHasKey('user_id');
        
        // Test valid user_id
        $log->user_id = 1;
        verify($log->validate())->true();
        
        // Test null user_id (should be valid for anonymous actions)
        $log->user_id = null;
        verify($log->validate())->true();
    }

    public function testBeforeSave()
    {
        $log = new AuditLog();
        $log->action = AuditLog::ACTION_LOGIN;
        
        verify($log->save())->true();
        verify($log->created_at)->notNull();
    }

    public function testLogMethod()
    {
        $log = AuditLog::log(AuditLog::ACTION_CREATE, 1, 1, Content::class, 1, ['title' => 'New Article']);
        
        verify($log)->isInstanceOf(AuditLog::class);
        verify($log->action)->equals(AuditLog::ACTION_CREATE);
        verify($log->tenant_id)->equals(1);
        verify($log->user_id)->equals(1);
        verify($log->model_class)->equals(Content::class);
        verify($log->model_id)->equals(1);
        verify($log->changes)->notNull();
    }

    public function testLogAuth()
    {
        $user = $this->tester->grabFixture('user', 0);
        $log = AuditLog::logAuth(AuditLog::ACTION_LOGIN, $user);
        
        verify($log)->isInstanceOf(AuditLog::class);
        verify($log->action)->equals(AuditLog::ACTION_LOGIN);
        verify($log->tenant_id)->equals($user->tenant_id);
        verify($log->user_id)->equals($user->id);
    }

    public function testLogModel()
    {
        $content = $this->tester->grabFixture('content', 0);
        $changes = ['title' => 'Updated Title'];
        
        // Mock user identity for the test
        $user = $this->tester->grabFixture('user', 0);
        Yii::$app->user->setIdentity($user);
        
        $log = AuditLog::logModel(AuditLog::ACTION_UPDATE, $content, $changes);
        
        verify($log)->isInstanceOf(AuditLog::class);
        verify($log->action)->equals(AuditLog::ACTION_UPDATE);
        verify($log->tenant_id)->equals($content->tenant_id);
        verify($log->model_class)->equals(get_class($content));
        verify($log->model_id)->equals($content->id);
    }

    public function testChangesArray()
    {
        $log = new AuditLog();
        $changes = ['title' => 'New Title', 'status' => 'published'];
        
        $log->setChangesArray($changes);
        verify($log->getChangesArray())->equals($changes);
        
        // Test with empty changes
        $log->setChangesArray([]);
        verify($log->getChangesArray())->equals([]);
    }

    public function testGetByTenant()
    {
        $tenant1Logs = AuditLog::getByTenant(1)->all();
        $tenant2Logs = AuditLog::getByTenant(2)->all();
        
        verify(count($tenant1Logs))->equals(2);
        verify(count($tenant2Logs))->equals(1);
        
        foreach ($tenant1Logs as $log) {
            verify($log->tenant_id)->equals(1);
        }
        
        foreach ($tenant2Logs as $log) {
            verify($log->tenant_id)->equals(2);
        }
    }

    public function testGetByUser()
    {
        $user1Logs = AuditLog::getByUser(1)->all();
        verify(count($user1Logs))->equals(2);
        
        foreach ($user1Logs as $log) {
            verify($log->user_id)->equals(1);
        }
    }

    public function testGetByModel()
    {
        $contentLogs = AuditLog::getByModel(Content::class, 1)->all();
        verify(count($contentLogs))->equals(1);
        
        foreach ($contentLogs as $log) {
            verify($log->model_class)->equals(Content::class);
            verify($log->model_id)->equals(1);
        }
    }

    public function testSearch()
    {
        // Test search by tenant
        $results = AuditLog::search(['tenant_id' => 1])->all();
        verify(count($results))->equals(2);
        
        // Test search by action
        $results = AuditLog::search(['action' => AuditLog::ACTION_LOGIN])->all();
        verify(count($results))->equals(1);
        
        // Test search by user
        $results = AuditLog::search(['user_id' => 1])->all();
        verify(count($results))->equals(2);
        
        // Test search by model class
        $results = AuditLog::search(['model_class' => Content::class])->all();
        verify(count($results))->equals(1);
        
        // Test combined search
        $results = AuditLog::search(['tenant_id' => 1, 'action' => AuditLog::ACTION_CREATE])->all();
        verify(count($results))->equals(1);
    }

    public function testGetActionStats()
    {
        $stats = AuditLog::getActionStats(1, 30);
        verify(count($stats))->greaterThan(0);
        
        foreach ($stats as $stat) {
            verify($stat)->arrayHasKey('action');
            verify($stat)->arrayHasKey('count');
        }
    }

    public function testGetUserActivityStats()
    {
        $stats = AuditLog::getUserActivityStats(1, 30);
        verify(count($stats))->greaterThan(0);
        
        foreach ($stats as $stat) {
            verify($stat)->arrayHasKey('user_id');
            verify($stat)->arrayHasKey('count');
        }
    }

    public function testGetRecentActivity()
    {
        $recentActivity = AuditLog::getRecentActivity(1, 10)->all();
        verify(count($recentActivity))->lessThanOrEqual(10);
        
        foreach ($recentActivity as $log) {
            verify($log->tenant_id)->equals(1);
        }
    }

    public function testGetActionName()
    {
        $log = $this->tester->grabFixture('audit_log', 0);
        $actionName = $log->getActionName();
        
        verify($actionName)->equals('Login');
    }

    public function testGetModelName()
    {
        $log = $this->tester->grabFixture('audit_log', 1);
        $modelName = $log->getModelName();
        
        verify($modelName)->equals('Content');
        
        // Test with no model class
        $log = $this->tester->grabFixture('audit_log', 0);
        $modelName = $log->getModelName();
        verify($modelName)->equals('');
    }

    public function testGetActions()
    {
        $actions = AuditLog::getActions();
        
        verify($actions)->contains(AuditLog::ACTION_LOGIN);
        verify($actions)->contains(AuditLog::ACTION_CREATE);
        verify($actions)->contains(AuditLog::ACTION_UPDATE);
        verify($actions)->contains(AuditLog::ACTION_DELETE);
        verify(count($actions))->greaterThan(0);
    }

    public function testRelationships()
    {
        $log = $this->tester->grabFixture('audit_log', 0);
        
        // Test tenant relationship
        verify($log->getTenant())->isInstanceOf('yii\db\ActiveQuery');
        $tenant = $log->tenant;
        verify($tenant)->isInstanceOf(Tenant::class);
        verify($tenant->id)->equals($log->tenant_id);
        
        // Test user relationship
        verify($log->getUser())->isInstanceOf('yii\db\ActiveQuery');
        $user = $log->user;
        verify($user)->isInstanceOf(User::class);
        verify($user->id)->equals($log->user_id);
    }
}