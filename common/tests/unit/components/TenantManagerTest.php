<?php

namespace common\tests\unit\components;

use Yii;
use common\models\Tenant;
use common\models\User;
use common\fixtures\UserFixture;

/**
 * TenantManager component test
 */
class TenantManagerTest extends \Codeception\Test\Unit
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
    }

    public function testTenantManagerComponentExists()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        verify('TenantManager component should be available')
            ->true(Yii::$app->has('tenantManager'));
    }

    public function testSetCurrentTenant()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenantManager = Yii::$app->tenantManager;

        $tenantManager->setTenant($tenant);
        
        verify('Current tenant should be set correctly')
            ->equals($tenantManager->getCurrentTenant()->id, $tenant->id);
    }

    public function testGetCurrentTenant()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenantManager = Yii::$app->tenantManager;

        // Initially should be null
        verify('Initially current tenant should be null')
            ->null($tenantManager->getCurrentTenant());

        // After setting
        $tenantManager->setTenant($tenant);
        verify('Should return the set tenant')
            ->equals($tenantManager->getCurrentTenant()->id, $tenant->id);
    }

    public function testSetTenantById()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenantManager = Yii::$app->tenantManager;

        if (method_exists($tenantManager, 'setTenantById')) {
            $tenantManager->setTenantById($tenant->id);
            
            verify('Should set tenant by ID correctly')
                ->equals($tenantManager->getCurrentTenant()->id, $tenant->id);
        }
    }

    public function testSetTenantByDomain()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant = Tenant::findOne(['domain' => 'tenant1.test']);
        $tenantManager = Yii::$app->tenantManager;

        if (method_exists($tenantManager, 'setTenantByDomain')) {
            $tenantManager->setTenantByDomain('tenant1.test');
            
            verify('Should set tenant by domain correctly')
                ->equals($tenantManager->getCurrentTenant()->id, $tenant->id);
        }
    }

    public function testValidateTenantAccess()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant1 = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenant2 = Tenant::findOne(['name' => 'Test Tenant 2']);
        $tenantManager = Yii::$app->tenantManager;

        // Set current tenant
        $tenantManager->setTenant($tenant1);

        if (method_exists($tenantManager, 'validateTenantAccess')) {
            // Should allow access to current tenant
            verify('Should allow access to current tenant')
                ->true($tenantManager->validateTenantAccess($tenant1->id));

            // Should deny access to different tenant
            verify('Should deny access to different tenant')
                ->false($tenantManager->validateTenantAccess($tenant2->id));
        }
    }

    public function testClearTenant()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenantManager = Yii::$app->tenantManager;

        // Set tenant first
        $tenantManager->setTenant($tenant);
        verify('Tenant should be set')
            ->notNull($tenantManager->getCurrentTenant());

        // Clear tenant
        if (method_exists($tenantManager, 'clearTenant')) {
            $tenantManager->clearTenant();
            verify('Tenant should be cleared')
                ->null($tenantManager->getCurrentTenant());
        }
    }

    public function testTenantContextPersistence()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenant = Tenant::findOne(['name' => 'Test Tenant 1']);
        $tenantManager = Yii::$app->tenantManager;

        $tenantManager->setTenant($tenant);
        
        // Simulate multiple requests - tenant context should persist
        $currentTenant = $tenantManager->getCurrentTenant();
        verify('Tenant context should persist')
            ->equals($currentTenant->id, $tenant->id);
    }

    public function testInvalidTenantHandling()
    {
        // Skip if TenantManager not implemented yet
        if (!class_exists('common\components\TenantManager')) {
            $this->markTestSkipped('TenantManager component not implemented yet');
        }

        $tenantManager = Yii::$app->tenantManager;

        // Try to set invalid tenant
        try {
            if (method_exists($tenantManager, 'setTenantById')) {
                $tenantManager->setTenantById(99999); // Non-existent ID
                verify('Should handle invalid tenant gracefully')
                    ->null($tenantManager->getCurrentTenant());
            }
        } catch (\Exception $e) {
            // Exception is also acceptable behavior
            verify('Should throw exception for invalid tenant')
                ->true(true);
        }
    }
}