<?php

namespace common\tests\unit\behaviors;

use Yii;
use common\models\User;
use common\models\Content;
use common\models\Tenant;
use common\fixtures\UserFixture;
use yii\db\ActiveRecord;
use yii\base\Behavior;

/**
 * TenantBehavior test
 */
class TenantBehaviorTest extends \Codeception\Test\Unit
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
        // Create test tenants
        $tenant1 = new Tenant([
            'name' => 'Test Tenant 1',
            'domain' => 'tenant1.test',
            'status' => 1
        ]);
        $tenant1->save();

        $tenant2 = new Tenant([
            'name' => 'Test Tenant 2', 
            'domain' => 'tenant2.test',
            'status' => 1
        ]);
        $tenant2->save();

        // Set current tenant context
        if (Yii::$app->has('tenantManager')) {
            Yii::$app->tenantManager->setTenant($tenant1);
        }
    }

    public function testTenantBehaviorAttached()
    {
        $content = new Content();
        $behaviors = $content->behaviors();
        
        verify('TenantBehavior should be attached to Content model')
            ->arrayHasKey('tenantBehavior', $behaviors);
    }

    public function testAutomaticTenantIdAssignment()
    {
        // Skip if TenantBehavior not implemented yet
        if (!class_exists('common\behaviors\TenantBehavior')) {
            $this->markTestSkipped('TenantBehavior not implemented yet');
        }

        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body content',
            'status' => 'draft'
        ]);

        // TenantBehavior should automatically set tenant_id
        $content->save();
        
        verify('Content should have tenant_id automatically set')
            ->notEmpty($content->tenant_id);
    }

    public function testTenantIsolationInQueries()
    {
        // Skip if TenantBehavior not implemented yet
        if (!class_exists('common\behaviors\TenantBehavior')) {
            $this->markTestSkipped('TenantBehavior not implemented yet');
        }

        // Create content for different tenants
        $tenant1 = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenant2 = Tenant::findOne(['name' => 'Test Tenant 2']);

        $content1 = new Content([
            'title' => 'Tenant 1 Content',
            'body' => 'Content for tenant 1',
            'status' => 'published',
            'tenant_id' => $tenant1->id
        ]);
        $content1->save();

        $content2 = new Content([
            'title' => 'Tenant 2 Content', 
            'body' => 'Content for tenant 2',
            'status' => 'published',
            'tenant_id' => $tenant2->id
        ]);
        $content2->save();

        // Set tenant context and verify isolation
        if (Yii::$app->has('tenantManager')) {
            Yii::$app->tenantManager->setTenant($tenant1);
        }

        $results = Content::find()->all();
        
        // Should only return content for current tenant
        verify('Should only return content for current tenant')
            ->count($results, 1);
        verify('Returned content should belong to current tenant')
            ->equals($results[0]->tenant_id, $tenant1->id);
    }

    public function testCrossTenantAccessPrevention()
    {
        // Skip if TenantBehavior not implemented yet
        if (!class_exists('common\behaviors\TenantBehavior')) {
            $this->markTestSkipped('TenantBehavior not implemented yet');
        }

        $tenant1 = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenant2 = Tenant::findOne(['name' => 'Test Tenant 2']);

        // Create content for tenant 2
        $content = new Content([
            'title' => 'Tenant 2 Content',
            'body' => 'Content for tenant 2', 
            'status' => 'published',
            'tenant_id' => $tenant2->id
        ]);
        $content->save();

        // Set current tenant to tenant 1
        if (Yii::$app->has('tenantManager')) {
            Yii::$app->tenantManager->setTenant($tenant1);
        }

        // Try to access content from tenant 2
        $foundContent = Content::findOne($content->id);
        
        verify('Should not be able to access content from different tenant')
            ->null($foundContent);
    }

    public function testTenantValidationOnSave()
    {
        // Skip if TenantBehavior not implemented yet
        if (!class_exists('common\behaviors\TenantBehavior')) {
            $this->markTestSkipped('TenantBehavior not implemented yet');
        }

        $tenant1 = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenant2 = Tenant::findOne(['name' => 'Test Tenant 2']);

        // Set current tenant context
        if (Yii::$app->has('tenantManager')) {
            Yii::$app->tenantManager->setTenant($tenant1);
        }

        // Try to save content with different tenant_id
        $content = new Content([
            'title' => 'Test Content',
            'body' => 'Test body',
            'status' => 'draft',
            'tenant_id' => $tenant2->id
        ]);

        $result = $content->save();
        
        verify('Should not allow saving content with different tenant_id')
            ->false($result);
    }
}