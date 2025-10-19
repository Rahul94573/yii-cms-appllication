<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\fixtures\ContentFixture;
use common\fixtures\FileFixture;
use common\models\User;
use common\models\Content;
use common\models\File;

class AjaxFeaturesCest
{
    /**
     * Load fixtures before db transaction begin
     */
    public function _fixtures()
    {
        return [
            'tenant' => TenantFixture::class,
            'user' => UserFixture::class,
            'content' => ContentFixture::class,
            'file' => FileFixture::class,
        ];
    }

    public function testAjaxFormSubmissionForContentCreation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to content creation page
        $I->amOnPage('/content/create');
        $I->seeResponseCodeIs(200);
        
        // Verify form has AJAX attributes
        $I->seeElement('form.ajax-form');
        $I->seeElement('form[data-ajax="true"]');
        
        // Submit form via AJAX
        $I->sendAjaxPostRequest('/content/create', [
            'Content[title]' => 'AJAX Test Article',
            'Content[slug]' => 'ajax-test-article',
            'Content[body]' => '<p>This is an AJAX test article.</p>',
            'Content[excerpt]' => 'AJAX test excerpt',
            'Content[status]' => 'draft',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Verify AJAX response
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Check if content was created
        $I->seeRecord(Content::class, [
            'title' => 'AJAX Test Article',
            'tenant_id' => $admin->tenant_id
        ]);
    }

    public function testAjaxFormValidationErrors(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Submit invalid content via AJAX (missing required fields)
        $I->sendAjaxPostRequest('/content/create', [
            'Content[title]' => '', // Empty title should cause validation error
            'Content[body]' => '',   // Empty body should cause validation error
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Should return validation errors
        $I->seeResponseCodeIs(422); // Unprocessable Entity
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'success' => false
        ]);
    }

    public function testAjaxUserFormSubmission(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user creation page
        $I->amOnPage('/user/create');
        $I->seeResponseCodeIs(200);
        
        // Verify form has AJAX attributes
        $I->seeElement('form.ajax-form');
        $I->seeElement('form[data-ajax="true"]');
        
        // Submit user creation via AJAX
        $I->sendAjaxPostRequest('/user/create', [
            'User[username]' => 'ajaxuser',
            'User[email]' => 'ajaxuser@tenant1.com',
            'User[password]' => 'password123',
            'User[role]' => 'editor',
            'User[status]' => User::STATUS_ACTIVE,
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Verify AJAX response
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Check if user was created
        $I->seeRecord(User::class, [
            'username' => 'ajaxuser',
            'tenant_id' => $admin->tenant_id
        ]);
    }

    public function testAutoSaveFunctionality(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content edit page
        $content = Content::findOne(['tenant_id' => $editor->tenant_id]);
        $I->amOnPage('/content/update?id=' . $content->id);
        $I->seeResponseCodeIs(200);
        
        // Verify auto-save form class exists
        $I->seeElement('form.auto-save');
        $I->seeElement('form[data-auto-save-url]');
        
        // Test auto-save endpoint
        $I->sendAjaxPostRequest('/content/auto-save', [
            'id' => $content->id,
            'Content[title]' => 'Auto-saved Title',
            'Content[body]' => '<p>Auto-saved content</p>',
            'auto_save' => '1',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Should return success response
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'success' => true
        ]);
    }

    public function testFileUploadProgressAjax(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file upload page
        $I->amOnPage('/file/upload');
        $I->seeResponseCodeIs(200);
        
        // Verify upload area exists
        $I->seeElement('.file-upload-area');
        $I->seeElement('[data-upload-area]');
        
        // Create test file for upload
        $testFile = codecept_data_dir() . 'ajax-test.txt';
        file_put_contents($testFile, 'AJAX file upload test content');
        
        // Test AJAX file upload endpoint
        $I->sendAjaxPostRequest('/file/upload-single', [
            'files' => [
                'name' => 'ajax-test.txt',
                'type' => 'text/plain',
                'size' => filesize($testFile)
            ],
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Should return upload progress response
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Clean up test file
        if (file_exists($testFile)) {
            unlink($testFile);
        }
    }

    public function testPjaxGridUpdates(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test content grid PJAX
        $I->amOnPage('/content/index');
        $I->seeElement('#content-pjax');
        
        // Send PJAX request for content filtering
        $I->sendAjaxGetRequest('/content/index', [
            'ContentSearch[status]' => 'published',
            '_pjax' => '#content-pjax'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Sample Article'); // Should contain published content
        
        // Test user grid PJAX
        $I->amOnPage('/user/index');
        $I->seeElement('#user-pjax');
        
        // Send PJAX request for user filtering
        $I->sendAjaxGetRequest('/user/index', [
            'UserSearch[role]' => 'admin',
            '_pjax' => '#user-pjax'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('admin'); // Should contain admin user
    }

    public function testAuditLogRealTimeUpdates(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to audit log page
        $I->amOnPage('/audit-log/index');
        $I->seeElement('#audit-log-pjax');
        
        // Test AJAX filtering
        $I->sendAjaxGetRequest('/audit-log/index', [
            'AuditLogSearch[action]' => 'create',
            '_pjax' => '#audit-log-pjax'
        ]);
        
        $I->seeResponseCodeIs(200);
        
        // Test statistics update endpoint
        $I->sendAjaxGetRequest('/audit-log/get-statistics');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'statistics' => []
        ]);
        
        // Test user filter endpoint
        $I->sendAjaxGetRequest('/audit-log/get-users');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
    }

    public function testRealTimeNotifications(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content edit page
        $content = Content::findOne(['tenant_id' => $editor->tenant_id]);
        $I->amOnPage('/content/update?id=' . $content->id);
        
        // Test collaborative editing status endpoint
        $I->sendAjaxPostRequest('/content/editing-status', [
            'id' => $content->id,
            'editing' => 1,
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Test active editors endpoint
        $I->sendAjaxGetRequest('/content/active-editors', [
            'id' => $content->id
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
    }

    public function testAjaxFormErrorHandling(FunctionalTester $I)
    {
        $viewer = User::findOne(['username' => 'viewer']);
        $I->amLoggedInAs($viewer);
        
        // Try to create content as viewer (should be forbidden)
        $I->sendAjaxPostRequest('/content/create', [
            'Content[title]' => 'Unauthorized Content',
            'Content[body]' => '<p>This should fail</p>',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Should return 403 Forbidden
        $I->seeResponseCodeIs(403);
        
        // Try to access non-existent resource
        $I->sendAjaxGetRequest('/content/view?id=99999');
        $I->seeResponseCodeIs(404);
    }

    public function testFileUploadValidationAjax(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test file type validation via AJAX
        $I->sendAjaxPostRequest('/file/upload-single', [
            'files' => [
                'name' => 'malicious.exe',
                'type' => 'application/x-executable',
                'size' => 1024
            ],
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Should return validation error
        $I->seeResponseCodeIs(422);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'success' => false
        ]);
        
        // Test file size validation
        $I->sendAjaxPostRequest('/file/upload-single', [
            'files' => [
                'name' => 'large-file.txt',
                'type' => 'text/plain',
                'size' => 50 * 1024 * 1024 // 50MB - should exceed limit
            ],
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        // Should return size validation error
        $I->seeResponseCodeIs(422);
        $I->seeResponseIsJson();
    }

    public function testAjaxSearchFunctionality(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test content search via AJAX
        $I->sendAjaxGetRequest('/content/index', [
            'ContentSearch[title]' => 'Sample',
            '_pjax' => '#content-pjax'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Sample Article');
        
        // Test user search via AJAX
        $I->sendAjaxGetRequest('/user/index', [
            'UserSearch[username]' => 'admin',
            '_pjax' => '#user-pjax'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('admin');
        
        // Test file search via AJAX
        $I->sendAjaxGetRequest('/file/index', [
            'FileSearch[filename]' => 'sample',
            '_pjax' => '#file-pjax'
        ]);
        
        $I->seeResponseCodeIs(200);
    }

    public function testAjaxBulkActions(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Get content IDs for bulk action
        $contentIds = Content::find()
            ->where(['tenant_id' => $admin->tenant_id])
            ->limit(2)
            ->select('id')
            ->column();
        
        if (count($contentIds) >= 2) {
            // Test bulk delete via AJAX
            $I->sendAjaxPostRequest('/content/bulk-action', [
                'action' => 'delete',
                'ids' => $contentIds,
                '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
            ]);
            
            $I->seeResponseCodeIs(200);
            $I->seeResponseIsJson();
            $I->seeResponseContainsJson([
                'success' => true
            ]);
        }
    }

    public function testAjaxLivePreview(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content creation page
        $I->amOnPage('/content/create');
        
        // Test live preview endpoint
        $I->sendAjaxPostRequest('/content/preview', [
            'title' => 'Live Preview Test',
            'body' => '<p>This is a <strong>live preview</strong> test.</p>',
            'excerpt' => 'Live preview excerpt',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'success' => true
        ]);
    }

    public function testAjaxFormClientSideValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user creation page
        $I->amOnPage('/user/create');
        
        // Check that form has validation attributes
        $I->seeElement('input[required]');
        $I->seeElement('input[type="email"]');
        $I->seeElement('form.ajax-form');
        
        // Verify JavaScript validation classes are present
        $I->seeElement('form[data-ajax="true"]');
        $I->seeElement('.needs-validation');
    }

    public function testAjaxTenantIsolation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Try to access content from another tenant via AJAX
        $otherTenantContent = Content::findOne(['tenant_id' => 2]);
        
        if ($otherTenantContent) {
            $I->sendAjaxGetRequest('/content/view?id=' . $otherTenantContent->id);
            $I->seeResponseCodeIs(403); // Should be forbidden
            
            // Try to update other tenant's content
            $I->sendAjaxPostRequest('/content/update?id=' . $otherTenantContent->id, [
                'Content[title]' => 'Hacked Title',
                '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
            ]);
            
            $I->seeResponseCodeIs(403); // Should be forbidden
        }
    }

    public function testAjaxSessionTimeout(FunctionalTester $I)
    {
        // Test AJAX request without authentication
        $I->sendAjaxGetRequest('/content/index');
        
        // Should redirect to login or return 401
        $response = $I->grabResponse();
        $statusCode = $I->grabResponseCode();
        
        // Either redirect (302) or unauthorized (401)
        $I->assertTrue(in_array($statusCode, [302, 401]));
    }

    public function testAjaxCsrfProtection(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Try AJAX request without CSRF token
        $I->sendAjaxPostRequest('/content/create', [
            'Content[title]' => 'CSRF Test',
            'Content[body]' => '<p>This should fail without CSRF token</p>'
            // No _csrf token
        ]);
        
        // Should return 400 Bad Request or 403 Forbidden
        $statusCode = $I->grabResponseCode();
        $I->assertTrue(in_array($statusCode, [400, 403]));
    }
}