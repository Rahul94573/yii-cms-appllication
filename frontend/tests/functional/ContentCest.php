<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\fixtures\ContentFixture;
use common\models\User;
use common\models\Content;

class ContentCest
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

    public function testContentIndexRequiresAuthentication(FunctionalTester $I)
    {
        $I->amOnPage('/content/index');
        $I->seeCurrentUrlEquals('/site/login');
    }

    public function testContentIndexForAdmin(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        $I->amOnPage('/content/index');
        $I->seeResponseCodeIs(200);
        $I->see('Content Management');
        
        // Should see tenant-specific content only
        $I->see('Sample Article');
        $I->see('Draft Article');
        $I->dontSee('Tenant 2 Article'); // Should not see other tenant's content
        
        // Check for action buttons
        $I->seeElement('.btn-success'); // Create button
        $I->seeElement('[title="View"]');
        $I->seeElement('[title="Update"]');
        $I->seeElement('[title="Delete"]');
    }

    public function testContentIndexForEditor(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        $I->amOnPage('/content/index');
        $I->seeResponseCodeIs(200);
        $I->see('Content Management');
        
        // Editor should see content but with limited actions
        $I->see('Sample Article');
        $I->see('Draft Article');
        $I->seeElement('[title="View"]');
        $I->seeElement('[title="Update"]');
    }

    public function testContentIndexForViewer(FunctionalTester $I)
    {
        $viewer = User::findOne(['username' => 'viewer']);
        $I->amLoggedInAs($viewer);
        
        $I->amOnPage('/content/index');
        $I->seeResponseCodeIs(200);
        $I->see('Content Management');
        
        // Viewer should only see published content and view action
        $I->see('Sample Article');
        $I->dontSee('Draft Article'); // Should not see drafts
        $I->seeElement('[title="View"]');
        $I->dontSeeElement('[title="Update"]');
        $I->dontSeeElement('[title="Delete"]');
    }

    public function testContentCreationWorkflow(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to content index
        $I->amOnPage('/content/index');
        $I->click('.btn-success'); // Create button
        
        // Should be on create page
        $I->seeInCurrentUrl('/content/create');
        $I->see('Create Content');
        
        // Fill out the form
        $I->fillField('Content[title]', 'Test Article');
        $I->fillField('Content[slug]', 'test-article');
        $I->fillField('Content[excerpt]', 'This is a test article excerpt.');
        
        // Fill rich text editor (assuming it has a textarea fallback)
        $I->fillField('Content[body]', '<p>This is the <strong>test article</strong> content.</p>');
        
        $I->selectOption('Content[status]', 'draft');
        
        // Submit the form
        $I->click('Save');
        
        // Should redirect to view or index page
        $I->see('Content created successfully');
        $I->see('Test Article');
    }

    public function testContentEditWorkflow(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to content index and edit existing content
        $I->amOnPage('/content/index');
        $I->click('[title="Update"]');
        
        // Should be on update page
        $I->seeInCurrentUrl('/content/update');
        $I->see('Update Content');
        
        // Modify the content
        $I->fillField('Content[title]', 'Updated Sample Article');
        $I->selectOption('Content[status]', 'published');
        
        // Submit the form
        $I->click('Save');
        
        // Should see success message
        $I->see('Content updated successfully');
        $I->see('Updated Sample Article');
    }

    public function testContentViewPage(FunctionalTester $I)
    {
        $viewer = User::findOne(['username' => 'viewer']);
        $I->amLoggedInAs($viewer);
        
        // Go to content index and view content
        $I->amOnPage('/content/index');
        $I->click('[title="View"]');
        
        // Should be on view page
        $I->seeInCurrentUrl('/content/view');
        $I->see('Sample Article');
        $I->see('This is a sample article content');
        
        // Check content details
        $I->see('Status: published');
        $I->see('Author: admin');
    }

    public function testContentDeletion(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to content index
        $I->amOnPage('/content/index');
        
        // Count initial content items
        $initialCount = Content::find()->where(['tenant_id' => $admin->tenant_id])->count();
        
        // Delete content (assuming delete button triggers confirmation)
        $I->click('[title="Delete"]');
        
        // Confirm deletion if there's a confirmation dialog
        if ($I->tryToSee('Are you sure')) {
            $I->click('Delete');
        }
        
        // Verify content was deleted
        $I->see('Content deleted successfully');
        
        // Verify count decreased
        $newCount = Content::find()->where(['tenant_id' => $admin->tenant_id])->count();
        $I->assertEquals($initialCount - 1, $newCount);
    }

    public function testTenantIsolationInContent(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Admin from tenant 1 should not see tenant 2 content
        $I->amOnPage('/content/index');
        $I->dontSee('Tenant 2 Article');
        
        // Try to access tenant 2 content directly (should be forbidden)
        $tenant2Content = Content::findOne(['tenant_id' => 2]);
        if ($tenant2Content) {
            $I->amOnPage('/content/view?id=' . $tenant2Content->id);
            $I->seeResponseCodeIs(403); // Forbidden
        }
    }

    public function testContentStatusWorkflow(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Create draft content
        $I->amOnPage('/content/create');
        $I->fillField('Content[title]', 'Workflow Test Article');
        $I->fillField('Content[slug]', 'workflow-test-article');
        $I->fillField('Content[body]', '<p>Testing status workflow.</p>');
        $I->selectOption('Content[status]', 'draft');
        $I->click('Save');
        
        // Verify it's created as draft
        $I->see('draft');
        
        // Update to published
        $I->click('[title="Update"]');
        $I->selectOption('Content[status]', 'published');
        $I->click('Save');
        
        // Verify status changed
        $I->see('published');
    }

    public function testContentFormValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to create page
        $I->amOnPage('/content/create');
        
        // Submit empty form
        $I->click('Save');
        
        // Should see validation errors
        $I->see('Title cannot be blank');
        $I->see('Body cannot be blank');
    }
}