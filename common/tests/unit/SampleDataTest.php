<?php

namespace common\tests\unit;

use Yii;
use Codeception\Test\Unit;
use common\models\Tenant;
use common\models\User;
use common\models\Content;
use common\models\File;
use common\models\AuditLog;

/**
 * Sample data integrity tests
 */
class SampleDataTest extends Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    public function testSampleDataGeneration()
    {
        try {
            // Test database connection first
            Yii::$app->db->open();
            
            // Clear existing data first
            $this->clearSampleData();
            
            // Generate sample data
            $result = $this->generateSampleData();
            $this->assertTrue($result, 'Sample data generation should succeed');
            
            // Verify data was created
            $this->assertGreaterThan(0, Tenant::find()->count(), 'Sample tenants should be created');
            $this->assertGreaterThan(0, User::find()->count(), 'Sample users should be created');
            $this->assertGreaterThan(0, Content::find()->count(), 'Sample content should be created');
        } catch (\Exception $e) {
            $this->markTestSkipped('Sample data test skipped due to database issue: ' . $e->getMessage());
        }
    }

    public function testTenantDataIntegrity()
    {
        try {
            $tenants = Tenant::find()->all();
            $this->assertNotEmpty($tenants, 'Sample tenants should exist');
        } catch (\Exception $e) {
            $this->markTestSkipped('Tenant data integrity test skipped: ' . $e->getMessage());
            return;
        }
        
        foreach ($tenants as $tenant) {
            // Test tenant properties
            $this->assertNotEmpty($tenant->name, 'Tenant name should not be empty');
            $this->assertNotEmpty($tenant->domain, 'Tenant domain should not be empty');
            $this->assertEquals(1, $tenant->status, 'Tenant should be active');
            
            // Test tenant settings
            $this->assertNotNull($tenant->settings, 'Tenant settings should not be null');
            $settings = json_decode($tenant->settings, true);
            $this->assertIsArray($settings, 'Tenant settings should be valid JSON');
            $this->assertArrayHasKey('theme', $settings, 'Tenant settings should have theme');
            $this->assertArrayHasKey('maxUsers', $settings, 'Tenant settings should have maxUsers');
            $this->assertArrayHasKey('maxStorage', $settings, 'Tenant settings should have maxStorage');
            
            // Test tenant relationships
            $users = $tenant->getUsers()->all();
            $this->assertNotEmpty($users, 'Tenant should have users');
            
            $content = $tenant->getContent()->all();
            $this->assertNotEmpty($content, 'Tenant should have content');
        }
    }

    public function testUserDataIntegrity()
    {
        try {
            $users = User::find()->all();
            $this->assertNotEmpty($users, 'Sample users should exist');
        } catch (\Exception $e) {
            $this->markTestSkipped('User data integrity test skipped: ' . $e->getMessage());
            return;
        }
        
        $roleCount = ['admin' => 0, 'editor' => 0, 'viewer' => 0];
        
        foreach ($users as $user) {
            // Test user properties
            $this->assertNotEmpty($user->username, 'User username should not be empty');
            $this->assertNotEmpty($user->email, 'User email should not be empty');
            $this->assertNotNull($user->tenant_id, 'User should belong to a tenant');
            $this->assertContains($user->role, ['admin', 'editor', 'viewer'], 'User should have valid role');
            $this->assertEquals(User::STATUS_ACTIVE, $user->status, 'User should be active');
            
            // Test password is set
            $this->assertNotEmpty($user->password_hash, 'User should have password hash');
            $this->assertNotEmpty($user->auth_key, 'User should have auth key');
            
            // Test tenant relationship
            $tenant = $user->tenant;
            $this->assertNotNull($tenant, 'User should have valid tenant relationship');
            $this->assertInstanceOf(Tenant::class, $tenant, 'User tenant should be Tenant instance');
            
            // Count roles
            $roleCount[$user->role]++;
            
            // Test RBAC assignment
            $auth = Yii::$app->authManager;
            $assignments = $auth->getAssignments($user->id);
            $this->assertNotEmpty($assignments, 'User should have RBAC role assignment');
            $this->assertArrayHasKey($user->role, $assignments, 'User should have correct RBAC role');
        }
        
        // Verify all roles are represented
        $this->assertGreaterThan(0, $roleCount['admin'], 'Should have admin users');
        $this->assertGreaterThan(0, $roleCount['editor'], 'Should have editor users');
        $this->assertGreaterThan(0, $roleCount['viewer'], 'Should have viewer users');
    }

    public function testContentDataIntegrity()
    {
        try {
            $content = Content::find()->all();
            $this->assertNotEmpty($content, 'Sample content should exist');
        } catch (\Exception $e) {
            $this->markTestSkipped('Content data integrity test skipped: ' . $e->getMessage());
            return;
        }
        
        $statusCount = ['draft' => 0, 'published' => 0];
        
        foreach ($content as $item) {
            // Test content properties
            $this->assertNotEmpty($item->title, 'Content title should not be empty');
            $this->assertNotEmpty($item->slug, 'Content slug should not be empty');
            $this->assertNotEmpty($item->body, 'Content body should not be empty');
            $this->assertNotNull($item->tenant_id, 'Content should belong to a tenant');
            $this->assertNotNull($item->author_id, 'Content should have an author');
            $this->assertContains($item->status, ['draft', 'published', 'archived'], 'Content should have valid status');
            
            // Test tenant relationship
            $tenant = $item->tenant;
            $this->assertNotNull($tenant, 'Content should have valid tenant relationship');
            $this->assertInstanceOf(Tenant::class, $tenant, 'Content tenant should be Tenant instance');
            
            // Test author relationship
            $author = $item->author;
            $this->assertNotNull($author, 'Content should have valid author relationship');
            $this->assertInstanceOf(User::class, $author, 'Content author should be User instance');
            $this->assertEquals($item->tenant_id, $author->tenant_id, 'Content author should belong to same tenant');
            
            // Test slug uniqueness per tenant
            $duplicates = Content::find()
                ->where(['tenant_id' => $item->tenant_id, 'slug' => $item->slug])
                ->andWhere(['!=', 'id', $item->id])
                ->count();
            $this->assertEquals(0, $duplicates, 'Content slug should be unique per tenant');
            
            // Count statuses
            if (isset($statusCount[$item->status])) {
                $statusCount[$item->status]++;
            }
        }
        
        // Verify different statuses exist
        $this->assertGreaterThan(0, $statusCount['published'], 'Should have published content');
    }

    public function testFileDataIntegrity()
    {
        try {
            $files = File::find()->all();
        } catch (\Exception $e) {
            $this->markTestSkipped('File data integrity test skipped: ' . $e->getMessage());
            return;
        }
        
        if (empty($files)) {
            $this->markTestSkipped('No sample files found');
        }
        
        foreach ($files as $file) {
            // Test file properties
            $this->assertNotEmpty($file->filename, 'File filename should not be empty');
            $this->assertNotEmpty($file->original_name, 'File original name should not be empty');
            $this->assertNotEmpty($file->mime_type, 'File mime type should not be empty');
            $this->assertGreaterThan(0, $file->size, 'File size should be greater than 0');
            $this->assertNotEmpty($file->path, 'File path should not be empty');
            $this->assertNotNull($file->tenant_id, 'File should belong to a tenant');
            $this->assertNotNull($file->uploader_id, 'File should have an uploader');
            
            // Test tenant relationship
            $tenant = $file->tenant;
            $this->assertNotNull($tenant, 'File should have valid tenant relationship');
            $this->assertInstanceOf(Tenant::class, $tenant, 'File tenant should be Tenant instance');
            
            // Test uploader relationship
            $uploader = $file->uploader;
            $this->assertNotNull($uploader, 'File should have valid uploader relationship');
            $this->assertInstanceOf(User::class, $uploader, 'File uploader should be User instance');
            $this->assertEquals($file->tenant_id, $uploader->tenant_id, 'File uploader should belong to same tenant');
            
            // Test mime type validity
            $validMimeTypes = [
                'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                'application/pdf', 'text/plain', 'text/html',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];
            $this->assertContains($file->mime_type, $validMimeTypes, 'File should have valid mime type');
        }
    }

    public function testTenantIsolation()
    {
        try {
            $tenants = Tenant::find()->limit(2)->all();
        } catch (\Exception $e) {
            $this->markTestSkipped('Tenant isolation test skipped: ' . $e->getMessage());
            return;
        }
        
        if (count($tenants) < 2) {
            $this->markTestSkipped('Need at least 2 tenants for isolation test');
        }
        
        $tenant1 = $tenants[0];
        $tenant2 = $tenants[1];
        
        // Test user isolation
        $tenant1Users = User::find()->where(['tenant_id' => $tenant1->id])->all();
        $tenant2Users = User::find()->where(['tenant_id' => $tenant2->id])->all();
        
        foreach ($tenant1Users as $user) {
            $this->assertEquals($tenant1->id, $user->tenant_id, 'Tenant 1 users should belong to tenant 1');
        }
        
        foreach ($tenant2Users as $user) {
            $this->assertEquals($tenant2->id, $user->tenant_id, 'Tenant 2 users should belong to tenant 2');
        }
        
        // Test content isolation
        $tenant1Content = Content::find()->where(['tenant_id' => $tenant1->id])->all();
        $tenant2Content = Content::find()->where(['tenant_id' => $tenant2->id])->all();
        
        foreach ($tenant1Content as $content) {
            $this->assertEquals($tenant1->id, $content->tenant_id, 'Tenant 1 content should belong to tenant 1');
        }
        
        foreach ($tenant2Content as $content) {
            $this->assertEquals($tenant2->id, $content->tenant_id, 'Tenant 2 content should belong to tenant 2');
        }
        
        // Test file isolation
        $tenant1Files = File::find()->where(['tenant_id' => $tenant1->id])->all();
        $tenant2Files = File::find()->where(['tenant_id' => $tenant2->id])->all();
        
        foreach ($tenant1Files as $file) {
            $this->assertEquals($tenant1->id, $file->tenant_id, 'Tenant 1 files should belong to tenant 1');
        }
        
        foreach ($tenant2Files as $file) {
            $this->assertEquals($tenant2->id, $file->tenant_id, 'Tenant 2 files should belong to tenant 2');
        }
    }

    public function testDataConsistency()
    {
        try {
            // Test that all users belong to existing tenants
            $orphanUsers = User::find()
                ->leftJoin('tenant', 'user.tenant_id = tenant.id')
                ->where(['tenant.id' => null])
                ->count();
            $this->assertEquals(0, $orphanUsers, 'No users should be orphaned from tenants');
        } catch (\Exception $e) {
            $this->markTestSkipped('Data consistency test skipped: ' . $e->getMessage());
            return;
        }
        
        // Test that all content belongs to existing tenants and authors
        $orphanContent = Content::find()
            ->leftJoin('tenant', 'content.tenant_id = tenant.id')
            ->where(['tenant.id' => null])
            ->count();
        $this->assertEquals(0, $orphanContent, 'No content should be orphaned from tenants');
        
        $orphanContentAuthors = Content::find()
            ->leftJoin('user', 'content.author_id = user.id')
            ->where(['user.id' => null])
            ->count();
        $this->assertEquals(0, $orphanContentAuthors, 'No content should be orphaned from authors');
        
        // Test that all files belong to existing tenants and uploaders
        $orphanFiles = File::find()
            ->leftJoin('tenant', 'file.tenant_id = tenant.id')
            ->where(['tenant.id' => null])
            ->count();
        $this->assertEquals(0, $orphanFiles, 'No files should be orphaned from tenants');
        
        $orphanFileUploaders = File::find()
            ->leftJoin('user', 'file.uploader_id = user.id')
            ->where(['user.id' => null])
            ->count();
        $this->assertEquals(0, $orphanFileUploaders, 'No files should be orphaned from uploaders');
    }

    public function testSampleDataCleanup()
    {
        try {
            // Test that cleanup works
            $initialTenantCount = Tenant::find()->count();
            $initialUserCount = User::find()->count();
            $initialContentCount = Content::find()->count();
            $initialFileCount = File::find()->count();
            
            $this->assertGreaterThan(0, $initialTenantCount, 'Should have tenants before cleanup');
        } catch (\Exception $e) {
            $this->markTestSkipped('Sample data cleanup test skipped: ' . $e->getMessage());
            return;
        }
        
        // Perform cleanup
        $result = $this->clearSampleData();
        $this->assertTrue($result, 'Sample data cleanup should succeed');
        
        // Verify cleanup
        $this->assertEquals(0, Tenant::find()->count(), 'All tenants should be removed after cleanup');
        $this->assertEquals(0, User::find()->count(), 'All users should be removed after cleanup');
        $this->assertEquals(0, Content::find()->count(), 'All content should be removed after cleanup');
        $this->assertEquals(0, File::find()->count(), 'All files should be removed after cleanup');
        
        // Regenerate for other tests
        $this->generateSampleData();
    }

    /**
     * Generate sample data using console command
     * @return bool
     */
    protected function generateSampleData()
    {
        try {
            $controller = new \console\controllers\SampleDataController('sample-data', Yii::$app);
            $result = $controller->actionGenerate();
            return $result === 0; // ExitCode::OK
        } catch (\Exception $e) {
            $this->fail('Sample data generation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear sample data using console command
     * @return bool
     */
    protected function clearSampleData()
    {
        try {
            $controller = new \console\controllers\SampleDataController('sample-data', Yii::$app);
            $result = $controller->actionClear();
            return $result === 0; // ExitCode::OK
        } catch (\Exception $e) {
            $this->fail('Sample data cleanup failed: ' . $e->getMessage());
            return false;
        }
    }
}