<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\fixtures\ContentFixture;
use common\models\User;
use common\models\Content;

class RealTimeCest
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
        ];
    }

    public function testRealTimeAutoSaveFeature(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content edit page
        $content = Content::findOne(['tenant_id' => $editor->tenant_id]);
        $I->amOnPage('/content/update?id=' . $content->id);
        
        // Verify auto-save elements are present
        $I->seeElement('form.auto-save');
        $I->seeElement('form[data-auto-save-url]');
        
        // Test auto-save functionality
        $originalTitle = $content->title;
        $newTitle = 'Auto-saved Title ' . time();
        
        // Simulate auto-save request
        $I->sendAjaxPostRequest($content->getAutoSaveUrl(), [
            'id' => $content->id,
            'Content[title]' => $newTitle,
            'Content[body]' => $content->body,
            'auto_save' => '1',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'success' => true,
            'message' => 'Draft saved'
        ]);
        
        // Verify auto-save indicator functionality exists
        $I->amOnPage('/content/update?id=' . $content->id);
        $I->seeInSource('auto-save-indicator');
        $I->seeInSource('showAutoSaveIndicator');
    }

    public function testCollaborativeEditingNotifications(FunctionalTester $I)
    {
        $editor1 = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor1);
        
        $content = Content::findOne(['tenant_id' => $editor1->tenant_id]);
        $I->amOnPage('/content/update?id=' . $content->id);
        
        // Test editing status notification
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
        
        // Response should contain editors array
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('editors', $response);
        
        // Test stopping editing notification
        $I->sendAjaxPostRequest('/content/editing-status', [
            'id' => $content->id,
            'editing' => 0,
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        
        // Verify collaborative editing JavaScript is loaded
        $I->amOnPage('/content/update?id=' . $content->id);
        $I->seeInSource('initializeCollaborativeEditing');
        $I->seeInSource('active-editors-indicator');
    }

    public function testLiveContentPreview(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content creation page
        $I->amOnPage('/content/create');
        
        // Verify live preview elements exist
        $I->seeElement('#live-preview');
        $I->seeInSource('initializeLivePreview');
        $I->seeInSource('updateLivePreview');
        
        // Test preview generation endpoint
        $I->sendAjaxPostRequest('/content/preview', [
            'title' => 'Live Preview Test Title',
            'body' => '<p>This is a <strong>live preview</strong> test with <em>formatting</em>.</p>',
            'excerpt' => 'This is the excerpt for live preview testing.',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('success', $response);
        $I->assertTrue($response['success']);
        $I->assertArrayHasKey('preview', $response);
        
        // Verify preview contains the content
        $I->assertStringContainsString('Live Preview Test Title', $response['preview']);
        $I->assertStringContainsString('live preview', $response['preview']);
        $I->assertStringContainsString('excerpt for live preview', $response['preview']);
    }

    public function testRealTimeStatisticsUpdates(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to audit log page (which has real-time statistics)
        $I->amOnPage('/audit-log/index');
        
        // Test statistics endpoint
        $I->sendAjaxGetRequest('/audit-log/get-statistics');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('statistics', $response);
        
        $statistics = $response['statistics'];
        $I->assertArrayHasKey('total', $statistics);
        $I->assertArrayHasKey('today', $statistics);
        $I->assertArrayHasKey('this_week', $statistics);
        $I->assertArrayHasKey('this_month', $statistics);
        
        // Verify statistics update JavaScript is present
        $I->seeInSource('updateStatistics');
        $I->seeInSource('cms-stats-number');
    }

    public function testRealTimeFormValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user creation page
        $I->amOnPage('/user/create');
        
        // Verify real-time validation JavaScript is loaded
        $I->seeInSource('initializeClientValidation');
        $I->seeInSource('validateField');
        $I->seeInSource('validateEmail');
        $I->seeInSource('validatePasswordConfirmation');
        
        // Test real-time validation endpoint
        $I->sendAjaxPostRequest('/user/validate-field', [
            'field' => 'username',
            'value' => 'testuser123',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Test email validation
        $I->sendAjaxPostRequest('/user/validate-field', [
            'field' => 'email',
            'value' => 'invalid-email',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('valid', $response);
        $I->assertFalse($response['valid']);
    }

    public function testRealTimeNotificationSystem(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to any page to test notification system
        $I->amOnPage('/content/index');
        
        // Verify notification JavaScript is loaded
        $I->seeInSource('showNotification');
        $I->seeInSource('getNotificationIcon');
        $I->seeInSource('CMS.showNotification');
        
        // Test notification endpoint
        $I->sendAjaxPostRequest('/site/notify', [
            'message' => 'Test notification message',
            'type' => 'success',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('success', $response);
        $I->assertTrue($response['success']);
    }

    public function testAutoSaveConflictResolution(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        $content = Content::findOne(['tenant_id' => $editor->tenant_id]);
        $originalUpdatedAt = $content->updated_at;
        
        // Simulate content being updated by another user
        $content->title = 'Updated by another user';
        $content->updated_at = time();
        $content->save(false);
        
        // Now try to auto-save with old timestamp
        $I->sendAjaxPostRequest('/content/auto-save', [
            'id' => $content->id,
            'Content[title]' => 'My auto-saved changes',
            'Content[body]' => $content->body,
            'original_updated_at' => $originalUpdatedAt,
            'auto_save' => '1',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(409); // Conflict
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('conflict', $response);
        $I->assertTrue($response['conflict']);
        $I->assertArrayHasKey('message', $response);
    }

    public function testRealTimeContentUpdates(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content index page
        $I->amOnPage('/content/index');
        
        // Verify PJAX is set up for real-time updates
        $I->seeElement('#content-pjax');
        $I->seeInSource('$.pjax');
        
        // Test content update notification endpoint
        $I->sendAjaxGetRequest('/content/check-updates', [
            'last_check' => time() - 60 // Check for updates in last minute
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('has_updates', $response);
        $I->assertArrayHasKey('updates', $response);
    }

    public function testRealTimeUserActivityTracking(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test user activity heartbeat endpoint
        $I->sendAjaxPostRequest('/site/heartbeat', [
            'page' => '/content/index',
            'action' => 'viewing',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        // Test active users endpoint
        $I->sendAjaxGetRequest('/site/active-users');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('active_users', $response);
        $I->assertIsArray($response['active_users']);
    }

    public function testRealTimeSearchSuggestions(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test search suggestions endpoint
        $I->sendAjaxGetRequest('/content/search-suggestions', [
            'q' => 'sam',
            'limit' => 5
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('suggestions', $response);
        $I->assertIsArray($response['suggestions']);
        
        // Should contain content matching "sam"
        $suggestions = $response['suggestions'];
        if (!empty($suggestions)) {
            $I->assertStringContainsStringIgnoringCase('sam', $suggestions[0]['title']);
        }
    }

    public function testRealTimeFileUploadProgress(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file upload page
        $I->amOnPage('/file/upload');
        
        // Verify upload progress JavaScript is loaded
        $I->seeInSource('XMLHttpRequest');
        $I->seeInSource('upload.addEventListener');
        $I->seeInSource('progress');
        
        // Test upload progress endpoint
        $I->sendAjaxGetRequest('/file/upload-progress', [
            'upload_id' => 'test_upload_123'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('progress', $response);
        $I->assertArrayHasKey('status', $response);
    }

    public function testRealTimeFormAutoComplete(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to content creation page
        $I->amOnPage('/content/create');
        
        // Test tag autocomplete endpoint
        $I->sendAjaxGetRequest('/content/autocomplete-tags', [
            'q' => 'tech'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('tags', $response);
        $I->assertIsArray($response['tags']);
        
        // Test user autocomplete for author field
        $I->sendAjaxGetRequest('/user/autocomplete', [
            'q' => 'adm'
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('users', $response);
        $I->assertIsArray($response['users']);
    }

    public function testRealTimeSystemHealthCheck(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test system health endpoint
        $I->sendAjaxGetRequest('/site/health-check');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('status', $response);
        $I->assertArrayHasKey('database', $response);
        $I->assertArrayHasKey('storage', $response);
        $I->assertArrayHasKey('memory', $response);
        
        // All health checks should be OK
        $I->assertEquals('ok', $response['status']);
        $I->assertEquals('ok', $response['database']);
        $I->assertEquals('ok', $response['storage']);
    }
}