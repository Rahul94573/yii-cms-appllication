<?php

namespace backend\tests\functional;

use backend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\fixtures\ContentFixture;
use common\fixtures\FileFixture;
use common\fixtures\AuditLogFixture;
use common\models\User;
use common\models\Tenant;
use common\models\Content;
use common\models\File;
use Yii;

/**
 * API Integration Tests
 * 
 * Tests all API endpoints for functionality, security, tenant isolation,
 * and role-based access control.
 */
class ApiIntegrationCest
{
    /**
     * Load fixtures for testing
     */
    public function _fixtures()
    {
        return [
            'tenants' => TenantFixture::class,
            'users' => UserFixture::class,
            'content' => ContentFixture::class,
            'files' => FileFixture::class,
            'audit_logs' => AuditLogFixture::class,
        ];
    }

    /**
     * Test authentication API endpoints
     */
    public function testAuthenticationEndpoints(FunctionalTester $I)
    {
        // Test login with valid credentials
        $I->sendPOST('/api/auth/login', [
            'username' => 'admin',
            'password' => 'password',
            'tenant_domain' => 'tenant1.example.com'
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['success' => true]);
        $I->seeResponseJsonMatchesJsonPath('$.data.token');
        $I->seeResponseJsonMatchesJsonPath('$.data.user.id');
        $I->seeResponseJsonMatchesJsonPath('$.data.user.tenant_id');

        // Store token for subsequent requests
        $response = json_decode($I->grabResponse(), true);
        $token = $response['data']['token'];

        // Test login with invalid credentials
        $I->sendPOST('/api/auth/login', [
            'username' => 'invalid',
            'password' => 'wrong',
            'tenant_domain' => 'tenant1.example.com'
        ]);
        $I->seeResponseCodeIs(401);
        $I->seeResponseIsJson();

        // Test login without tenant domain
        $I->sendPOST('/api/auth/login', [
            'username' => 'admin',
            'password' => 'password'
        ]);
        $I->seeResponseCodeIs(200); // Should work for backward compatibility

        // Test token refresh
        $I->haveHttpHeader('Authorization', 'Bearer ' . $token);
        $I->sendPOST('/api/auth/refresh');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        $I->seeResponseJsonMatchesJsonPath('$.data.token');

        // Test logout
        $I->sendPOST('/api/auth/logout');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
    }

    /**
     * Test user management API endpoints with RBAC
     */
    public function testUserManagementEndpoints(FunctionalTester $I)
    {
        // Login as admin
        $adminToken = $this->loginAsAdmin($I);
        
        // Test user listing (admin access)
        $I->haveHttpHeader('Authorization', 'Bearer ' . $adminToken);
        $I->sendGET('/api/users');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseJsonMatchesJsonPath('$.data[0].id');
        
        // Test creating new user
        $I->sendPOST('/api/users', [
            'username' => 'newuser',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'role' => 'editor'
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        $I->seeResponseJsonMatchesJsonPath('$.data.id');
        
        $newUserId = json_decode($I->grabResponse(), true)['data']['id'];
        
        // Test viewing user details
        $I->sendGET("/api/users/{$newUserId}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['username' => 'newuser']);
        
        // Test updating user
        $I->sendPUT("/api/users/{$newUserId}", [
            'email' => 'updated@example.com',
            'role' => 'viewer'
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        
        // Test deleting user
        $I->sendDELETE("/api/users/{$newUserId}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        
        // Test access control - login as editor
        $editorToken = $this->loginAsEditor($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $editorToken);
        
        // Editor should not be able to create users
        $I->sendPOST('/api/users', [
            'username' => 'unauthorized',
            'email' => 'unauthorized@example.com',
            'password' => 'password123'
        ]);
        $I->seeResponseCodeIs(403);
    }

    /**
     * Test content management API endpoints with tenant isolation
     */
    public function testContentManagementEndpoints(FunctionalTester $I)
    {
        // Login as editor
        $editorToken = $this->loginAsEditor($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $editorToken);
        
        // Test content listing
        $I->sendGET('/api/content');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Test creating content
        $I->sendPOST('/api/content', [
            'title' => 'Test Article',
            'body' => '<p>This is a test article with <strong>rich text</strong>.</p>',
            'excerpt' => 'Test excerpt',
            'status' => 'draft'
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        $I->seeResponseJsonMatchesJsonPath('$.data.id');
        
        $contentId = json_decode($I->grabResponse(), true)['data']['id'];
        
        // Test viewing content
        $I->sendGET("/api/content/{$contentId}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['title' => 'Test Article']);
        
        // Test updating content
        $I->sendPUT("/api/content/{$contentId}", [
            'title' => 'Updated Article',
            'status' => 'published'
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        
        // Test content filtering by status
        $I->sendGET('/api/content?status=published');
        $I->seeResponseCodeIs(200);
        
        // Test deleting content
        $I->sendDELETE("/api/content/{$contentId}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['success' => true]);
        
        // Test tenant isolation - login as different tenant user
        $otherTenantToken = $this->loginAsUserFromDifferentTenant($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $otherTenantToken);
        
        // Should not see content from other tenant
        $I->sendGET('/api/content');
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        $I->assertEmpty($response['data']); // Should be empty for different tenant
    }

    /**
     * Test file management API endpoints
     */
    public function testFileManagementEndpoints(FunctionalTester $I)
    {
        // Login as editor
        $editorToken = $this->loginAsEditor($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $editorToken);
        
        // Test file listing
        $I->sendGET('/api/files');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Test file upload (simulate with POST data)
        $I->sendPOST('/api/files', [], [
            'file' => [
                'name' => 'test.jpg',
                'type' => 'image/jpeg',
                'size' => 1024,
                'tmp_name' => '/tmp/test.jpg'
            ]
        ]);
        // Note: This will fail without actual file, but tests the endpoint structure
        $I->seeResponseCodeIs(400); // Expected due to no actual file
        
        // Test file filtering by MIME type
        $I->sendGET('/api/files?mime_type=image');
        $I->seeResponseCodeIs(200);
        
        // Test access control - viewer should not upload files
        $viewerToken = $this->loginAsViewer($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $viewerToken);
        
        $I->sendPOST('/api/files', [], [
            'file' => [
                'name' => 'unauthorized.jpg',
                'type' => 'image/jpeg',
                'size' => 1024
            ]
        ]);
        $I->seeResponseCodeIs(403);
    }

    /**
     * Test audit log API endpoints
     */
    public function testAuditLogEndpoints(FunctionalTester $I)
    {
        // Login as admin (only admins can view audit logs)
        $adminToken = $this->loginAsAdmin($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $adminToken);
        
        // Test audit log listing
        $I->sendGET('/api/audit-logs');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Test audit log filtering
        $I->sendGET('/api/audit-logs?action=login');
        $I->seeResponseCodeIs(200);
        
        // Test date range filtering
        $I->sendGET('/api/audit-logs?date_from=2024-01-01&date_to=2024-12-31');
        $I->seeResponseCodeIs(200);
        
        // Test audit log statistics
        $I->sendGET('/api/audit-logs/stats');
        $I->seeResponseCodeIs(200);
        $I->seeResponseJsonMatchesJsonPath('$.data.summary.total_logs');
        
        // Test audit log export
        $I->sendGET('/api/audit-logs/export');
        $I->seeResponseCodeIs(200);
        $I->seeHttpHeader('Content-Type', 'text/csv; charset=utf-8');
        
        // Test access control - editor should not access audit logs
        $editorToken = $this->loginAsEditor($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $editorToken);
        
        $I->sendGET('/api/audit-logs');
        $I->seeResponseCodeIs(403);
    }

    /**
     * Test tenant isolation across all endpoints
     */
    public function testTenantIsolation(FunctionalTester $I)
    {
        // Create content as tenant1 user
        $tenant1Token = $this->loginAsAdmin($I); // Admin from tenant1
        $I->haveHttpHeader('Authorization', 'Bearer ' . $tenant1Token);
        
        $I->sendPOST('/api/content', [
            'title' => 'Tenant1 Content',
            'body' => '<p>This belongs to tenant1</p>',
            'status' => 'published'
        ]);
        $I->seeResponseCodeIs(200);
        
        // Switch to tenant2 user
        $tenant2Token = $this->loginAsUserFromDifferentTenant($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $tenant2Token);
        
        // Should not see tenant1 content
        $I->sendGET('/api/content');
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        
        // Verify no content from tenant1 is visible
        foreach ($response['data'] as $content) {
            $I->assertNotEquals('Tenant1 Content', $content['title']);
        }
        
        // Test user isolation
        $I->sendGET('/api/users');
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        
        // All users should belong to current tenant
        foreach ($response['data'] as $user) {
            $I->assertNotEquals(1, $user['tenant_id']); // Assuming tenant1 has ID 1
        }
    }

    /**
     * Test API security measures
     */
    public function testApiSecurity(FunctionalTester $I)
    {
        // Test unauthorized access
        $I->sendGET('/api/users');
        $I->seeResponseCodeIs(401);
        
        // Test invalid token
        $I->haveHttpHeader('Authorization', 'Bearer invalid_token');
        $I->sendGET('/api/users');
        $I->seeResponseCodeIs(401);
        
        // Test CORS headers
        $I->sendOPTIONS('/api/users');
        $I->seeResponseCodeIs(200);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        
        // Test input validation
        $adminToken = $this->loginAsAdmin($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $adminToken);
        
        // Test creating user with invalid data
        $I->sendPOST('/api/users', [
            'username' => '', // Empty username
            'email' => 'invalid-email', // Invalid email
            'password' => '123' // Too short password
        ]);
        $I->seeResponseCodeIs(400);
        
        // Test SQL injection prevention
        $I->sendGET('/api/content?status=\'; DROP TABLE content; --');
        $I->seeResponseCodeIs(200); // Should not cause error, just return empty results
        
        // Test XSS prevention in content
        $I->sendPOST('/api/content', [
            'title' => '<script>alert("xss")</script>',
            'body' => '<script>alert("xss")</script><p>Safe content</p>',
            'status' => 'draft'
        ]);
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        $I->assertStringNotContainsString('<script>', $response['data']['title']);
    }

    /**
     * Test role-based access control across endpoints
     */
    public function testRoleBasedAccessControl(FunctionalTester $I)
    {
        // Test admin permissions
        $adminToken = $this->loginAsAdmin($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $adminToken);
        
        // Admin can access all endpoints
        $I->sendGET('/api/users');
        $I->seeResponseCodeIs(200);
        
        $I->sendGET('/api/content');
        $I->seeResponseCodeIs(200);
        
        $I->sendGET('/api/files');
        $I->seeResponseCodeIs(200);
        
        $I->sendGET('/api/audit-logs');
        $I->seeResponseCodeIs(200);
        
        // Test editor permissions
        $editorToken = $this->loginAsEditor($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $editorToken);
        
        // Editor can manage content and files
        $I->sendGET('/api/content');
        $I->seeResponseCodeIs(200);
        
        $I->sendGET('/api/files');
        $I->seeResponseCodeIs(200);
        
        // Editor cannot manage users or view audit logs
        $I->sendGET('/api/users');
        $I->seeResponseCodeIs(403);
        
        $I->sendGET('/api/audit-logs');
        $I->seeResponseCodeIs(403);
        
        // Test viewer permissions
        $viewerToken = $this->loginAsViewer($I);
        $I->haveHttpHeader('Authorization', 'Bearer ' . $viewerToken);
        
        // Viewer can only view content
        $I->sendGET('/api/content');
        $I->seeResponseCodeIs(200);
        
        // Viewer cannot create content
        $I->sendPOST('/api/content', [
            'title' => 'Unauthorized Content',
            'body' => '<p>Should not be created</p>'
        ]);
        $I->seeResponseCodeIs(403);
        
        // Viewer cannot manage files
        $I->sendPOST('/api/files', []);
        $I->seeResponseCodeIs(403);
    }

    /**
     * Helper method to login as admin and return token
     */
    private function loginAsAdmin(FunctionalTester $I): string
    {
        $I->sendPOST('/api/auth/login', [
            'username' => 'admin',
            'password' => 'password',
            'tenant_domain' => 'tenant1.example.com'
        ]);
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        return $response['data']['token'];
    }

    /**
     * Helper method to login as editor and return token
     */
    private function loginAsEditor(FunctionalTester $I): string
    {
        $I->sendPOST('/api/auth/login', [
            'username' => 'editor',
            'password' => 'password',
            'tenant_domain' => 'tenant1.example.com'
        ]);
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        return $response['data']['token'];
    }

    /**
     * Helper method to login as viewer and return token
     */
    private function loginAsViewer(FunctionalTester $I): string
    {
        $I->sendPOST('/api/auth/login', [
            'username' => 'viewer',
            'password' => 'password',
            'tenant_domain' => 'tenant1.example.com'
        ]);
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        return $response['data']['token'];
    }

    /**
     * Helper method to login as user from different tenant
     */
    private function loginAsUserFromDifferentTenant(FunctionalTester $I): string
    {
        $I->sendPOST('/api/auth/login', [
            'username' => 'admin2',
            'password' => 'password',
            'tenant_domain' => 'tenant2.example.com'
        ]);
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        return $response['data']['token'];
    }
}