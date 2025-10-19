<?php

namespace common\tests\unit\models;

use Yii;
use common\models\Tenant;
use common\fixtures\TenantFixture;

/**
 * Tenant model test
 */
class TenantTest extends \Codeception\Test\Unit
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
            ]
        ];
    }

    public function testValidation()
    {
        $tenant = new Tenant();
        
        // Test required fields
        verify($tenant->validate())->false();
        verify($tenant->errors)->arrayHasKey('name');
        
        // Test valid tenant
        $tenant->name = 'Test Tenant';
        $tenant->domain = 'test.example.com';
        verify($tenant->validate())->true();
    }

    public function testDomainValidation()
    {
        $tenant = new Tenant();
        $tenant->name = 'Test Tenant';
        
        // Test invalid domain format
        $tenant->domain = 'invalid domain';
        verify($tenant->validate())->false();
        verify($tenant->errors)->arrayHasKey('domain');
        
        // Test valid domain
        $tenant->domain = 'valid.example.com';
        verify($tenant->validate())->true();
    }

    public function testDomainUniqueness()
    {
        $tenant = new Tenant();
        $tenant->name = 'Test Tenant';
        $tenant->domain = 'tenant1.example.com'; // Existing domain from fixture
        
        verify($tenant->validate())->false();
        verify($tenant->errors)->arrayHasKey('domain');
    }

    public function testStatusValidation()
    {
        $tenant = new Tenant();
        $tenant->name = 'Test Tenant';
        
        // Test invalid status
        $tenant->status = 99;
        verify($tenant->validate())->false();
        verify($tenant->errors)->arrayHasKey('status');
        
        // Test valid status
        $tenant->status = Tenant::STATUS_ACTIVE;
        verify($tenant->validate())->true();
    }

    public function testDefaultStatus()
    {
        $tenant = new Tenant();
        $tenant->name = 'Test Tenant';
        $tenant->validate();
        
        verify($tenant->status)->equals(Tenant::STATUS_ACTIVE);
    }

    public function testFindByDomain()
    {
        $tenant = Tenant::findByDomain('tenant1.example.com');
        verify($tenant)->notNull();
        verify($tenant->name)->equals('Test Tenant 1');
        
        // Test inactive tenant
        $inactiveTenant = Tenant::findByDomain('inactive.example.com');
        verify($inactiveTenant)->null();
        
        // Test non-existent domain
        $nonExistent = Tenant::findByDomain('nonexistent.example.com');
        verify($nonExistent)->null();
    }

    public function testGetActive()
    {
        $activeTenants = Tenant::getActive()->all();
        verify(count($activeTenants))->equals(2);
        
        foreach ($activeTenants as $tenant) {
            verify($tenant->status)->equals(Tenant::STATUS_ACTIVE);
        }
    }

    public function testSettingsArray()
    {
        $tenant = $this->tester->grabFixture('tenant', 0);
        
        $settings = $tenant->getSettingsArray();
        verify($settings)->arrayHasKey('theme');
        verify($settings['theme'])->equals('default');
        verify($settings)->arrayHasKey('features');
        verify($settings['features'])->contains('blog');
        
        // Test setting new settings
        $newSettings = ['theme' => 'custom', 'language' => 'en'];
        $tenant->setSettingsArray($newSettings);
        verify($tenant->getSettingsArray())->equals($newSettings);
    }

    public function testIsActive()
    {
        $activeTenant = $this->tester->grabFixture('tenant', 0);
        verify($activeTenant->isActive())->true();
        
        $inactiveTenant = $this->tester->grabFixture('tenant', 2);
        verify($inactiveTenant->isActive())->false();
    }

    public function testRelationships()
    {
        $tenant = $this->tester->grabFixture('tenant', 0);
        
        // Test users relationship
        verify($tenant->getUsers())->isInstanceOf('yii\db\ActiveQuery');
        
        // Test contents relationship
        verify($tenant->getContents())->isInstanceOf('yii\db\ActiveQuery');
        
        // Test files relationship
        verify($tenant->getFiles())->isInstanceOf('yii\db\ActiveQuery');
        
        // Test audit logs relationship
        verify($tenant->getAuditLogs())->isInstanceOf('yii\db\ActiveQuery');
    }

    public function testTimestampBehavior()
    {
        $tenant = new Tenant();
        $tenant->name = 'New Tenant';
        $tenant->domain = 'new.example.com';
        
        verify($tenant->save())->true();
        verify($tenant->created_at)->notNull();
        verify($tenant->updated_at)->notNull();
        verify($tenant->created_at)->equals($tenant->updated_at);
    }
}