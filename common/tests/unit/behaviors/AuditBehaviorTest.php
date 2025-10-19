<?php

namespace common\tests\unit\behaviors;

use Yii;
use common\models\User;
use common\models\Content;
use common\models\AuditLog;
use common\models\Tenant;
use common\fixtures\UserFixture;

/**
 * AuditBehavior test
 */
class AuditBehaviorTest extends \Codeception\Test\Unit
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

    public function testAuditBehaviorAttached()
    {
        $content = new Content();
        $behaviors = $content->behaviors();
        
        verify('AuditBehavior should be attached to Content model')
            ->arrayHasKey('auditBehavior', $behaviors);
    }

    public function testCreateOperationLogged()
    {
        // Skip if AuditBehavior not implemented yet
        if (!class_exists('common\behaviors\AuditBehavior')) {
            $this->markTestSkipped('AuditBehavior not implemented yet');
        }

        $initialCount = AuditLog::find()->count();

        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body content',
            'status' => 'draft'
        ]);
        $content->save();

        $finalCount = AuditLog::find()->count();
        
        verify('Create operation should be logged')
            ->equals($finalCount, $initialCount + 1);

        $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
        verify('Audit log should record create action')
            ->equals($auditLog->action, 'create');
        verify('Audit log should record model class')
            ->equals($auditLog->model_class, Content::class);
        verify('Audit log should record model ID')
            ->equals($auditLog->model_id, $content->id);
    }

    public function testUpdateOperationLogged()
    {
        // Skip if AuditBehavior not implemented yet
        if (!class_exists('common\behaviors\AuditBehavior')) {
            $this->markTestSkipped('AuditBehavior not implemented yet');
        }

        // Create initial content
        $content = new Content([
            'title' => 'Original Title',
            'body' => 'Original body',
            'status' => 'draft'
        ]);
        $content->save();

        // Clear audit logs after creation
        AuditLog::deleteAll();
        $initialCount = AuditLog::find()->count();

        // Update content
        $content->title = 'Updated Title';
        $content->save();

        $finalCount = AuditLog::find()->count();
        
        verify('Update operation should be logged')
            ->equals($finalCount, $initialCount + 1);

        $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
        verify('Audit log should record update action')
            ->equals($auditLog->action, 'update');
        
        // Check if changes are recorded
        if ($auditLog->changes) {
            $changes = json_decode($auditLog->changes, true);
            verify('Changes should be recorded')
                ->arrayHasKey('title', $changes);
        }
    }

    public function testDeleteOperationLogged()
    {
        // Skip if AuditBehavior not implemented yet
        if (!class_exists('common\behaviors\AuditBehavior')) {
            $this->markTestSkipped('AuditBehavior not implemented yet');
        }

        // Create content
        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body',
            'status' => 'draft'
        ]);
        $content->save();
        $contentId = $content->id;

        // Clear audit logs after creation
        AuditLog::deleteAll();
        $initialCount = AuditLog::find()->count();

        // Delete content
        $content->delete();

        $finalCount = AuditLog::find()->count();
        
        verify('Delete operation should be logged')
            ->equals($finalCount, $initialCount + 1);

        $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
        verify('Audit log should record delete action')
            ->equals($auditLog->action, 'delete');
        verify('Audit log should record deleted model ID')
            ->equals($auditLog->model_id, $contentId);
    }

    public function testUserContextCaptured()
    {
        // Skip if AuditBehavior not implemented yet
        if (!class_exists('common\behaviors\AuditBehavior')) {
            $this->markTestSkipped('AuditBehavior not implemented yet');
        }

        // Login a user
        $user = User::findOne(['username' => 'bayer.hudson']);
        if ($user) {
            Yii::$app->user->login($user);
        }

        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body',
            'status' => 'draft'
        ]);
        $content->save();

        $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
        
        if ($user) {
            verify('Audit log should capture user ID')
                ->equals($auditLog->user_id, $user->id);
        }
    }

    public function testIpAddressAndUserAgentCaptured()
    {
        // Skip if AuditBehavior not implemented yet
        if (!class_exists('common\behaviors\AuditBehavior')) {
            $this->markTestSkipped('AuditBehavior not implemented yet');
        }

        // Mock request data
        if (Yii::$app->has('request')) {
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $_SERVER['HTTP_USER_AGENT'] = 'Test User Agent';
        }

        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body',
            'status' => 'draft'
        ]);
        $content->save();

        $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
        
        verify('Audit log should capture IP address')
            ->notEmpty($auditLog->ip_address);
        verify('Audit log should capture user agent')
            ->notEmpty($auditLog->user_agent);
    }

    public function testTenantIsolationInAuditLogs()
    {
        // Skip if AuditBehavior not implemented yet
        if (!class_exists('common\behaviors\AuditBehavior')) {
            $this->markTestSkipped('AuditBehavior not implemented yet');
        }

        $tenant = Tenant::findOne(['name' => 'Test Tenant']);

        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body',
            'status' => 'draft'
        ]);
        $content->save();

        $auditLog = AuditLog::find()->orderBy(['id' => SORT_DESC])->one();
        
        verify('Audit log should be associated with current tenant')
            ->equals($auditLog->tenant_id, $tenant->id);
    }
}