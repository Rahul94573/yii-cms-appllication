<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\models\User;

class UserManagementCest
{
    /**
     * Load fixtures before db transaction begin
     */
    public function _fixtures()
    {
        return [
            'tenant' => TenantFixture::class,
            'user' => UserFixture::class,
        ];
    }

    public function testUserManagementRequiresAuthentication(FunctionalTester $I)
    {
        $I->amOnPage('/user/index');
        $I->seeCurrentUrlEquals('/site/login');
    }

    public function testUserManagementForAdmin(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        $I->amOnPage('/user/index');
        $I->seeResponseCodeIs(200);
        $I->see('User Management');
        
        // Should see tenant-specific users only
        $I->see('admin');
        $I->see('editor');
        $I->see('viewer');
        $I->dontSee('admin2'); // Should not see other tenant's users
        
        // Check for admin actions
        $I->seeElement('.btn-success'); // Create user button
        $I->seeElement('[title="Update"]');
        $I->seeElement('[title="Delete"]');
    }

    public function testUserManagementForEditor(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Editors should not have access to user management
        $I->amOnPage('/user/index');
        $I->seeResponseCodeIs(403); // Forbidden
    }

    public function testUserManagementForViewer(FunctionalTester $I)
    {
        $viewer = User::findOne(['username' => 'viewer']);
        $I->amLoggedInAs($viewer);
        
        // Viewers should not have access to user management
        $I->amOnPage('/user/index');
        $I->seeResponseCodeIs(403); // Forbidden
    }

    public function testUserCreationWorkflow(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user index
        $I->amOnPage('/user/index');
        $I->click('.btn-success'); // Create user button
        
        // Should be on create page
        $I->seeInCurrentUrl('/user/create');
        $I->see('Create User');
        
        // Fill out the form
        $I->fillField('User[username]', 'newuser');
        $I->fillField('User[email]', 'newuser@tenant1.com');
        $I->fillField('User[password]', 'password123');
        $I->selectOption('User[role]', 'editor');
        $I->selectOption('User[status]', User::STATUS_ACTIVE);
        
        // Submit the form
        $I->click('Save');
        
        // Should redirect and show success
        $I->see('User created successfully');
        $I->see('newuser');
    }

    public function testUserEditWorkflow(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user index and edit existing user
        $I->amOnPage('/user/index');
        $I->click('[title="Update"]');
        
        // Should be on update page
        $I->seeInCurrentUrl('/user/update');
        $I->see('Update User');
        
        // Modify the user
        $I->selectOption('User[role]', 'admin');
        $I->selectOption('User[status]', User::STATUS_ACTIVE);
        
        // Submit the form
        $I->click('Save');
        
        // Should see success message
        $I->see('User updated successfully');
    }

    public function testUserDeletion(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user index
        $I->amOnPage('/user/index');
        
        // Count initial users
        $initialCount = User::find()->where(['tenant_id' => $admin->tenant_id])->count();
        
        // Delete user (assuming delete button triggers confirmation)
        $I->click('[title="Delete"]');
        
        // Confirm deletion if there's a confirmation dialog
        if ($I->tryToSee('Are you sure')) {
            $I->click('Delete');
        }
        
        // Verify user was deleted
        $I->see('User deleted successfully');
        
        // Verify count decreased
        $newCount = User::find()->where(['tenant_id' => $admin->tenant_id])->count();
        $I->assertEquals($initialCount - 1, $newCount);
    }

    public function testTenantIsolationInUserManagement(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Admin from tenant 1 should not see tenant 2 users
        $I->amOnPage('/user/index');
        $I->dontSee('admin2');
        
        // Try to access tenant 2 user directly (should be forbidden)
        $tenant2User = User::findOne(['tenant_id' => 2]);
        if ($tenant2User) {
            $I->amOnPage('/user/update?id=' . $tenant2User->id);
            $I->seeResponseCodeIs(403); // Forbidden
        }
    }

    public function testRoleAssignment(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user edit page
        $I->amOnPage('/user/index');
        $I->click('[title="Update"]');
        
        // Check role options are available
        $I->seeElement('select[name="User[role]"]');
        $I->seeOptionIsSelected('User[role]', 'admin');
        
        // Change role
        $I->selectOption('User[role]', 'editor');
        $I->click('Save');
        
        // Verify role was changed
        $I->see('User updated successfully');
    }

    public function testUserFormValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to create page
        $I->amOnPage('/user/create');
        
        // Submit empty form
        $I->click('Save');
        
        // Should see validation errors
        $I->see('Username cannot be blank');
        $I->see('Email cannot be blank');
        $I->see('Password cannot be blank');
    }

    public function testUserStatusManagement(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user edit page
        $I->amOnPage('/user/index');
        $I->click('[title="Update"]');
        
        // Check status options
        $I->seeElement('select[name="User[status]"]');
        
        // Change status to inactive
        $I->selectOption('User[status]', User::STATUS_INACTIVE);
        $I->click('Save');
        
        // Verify status was changed
        $I->see('User updated successfully');
    }

    public function testPasswordChangeWorkflow(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user edit page
        $I->amOnPage('/user/index');
        $I->click('[title="Update"]');
        
        // Change password
        $I->fillField('User[password]', 'newpassword123');
        $I->click('Save');
        
        // Should see success message
        $I->see('User updated successfully');
    }

    public function testUserSearch(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to user index
        $I->amOnPage('/user/index');
        
        // Check if search functionality exists
        if ($I->tryToSeeElement('#user-search')) {
            $I->fillField('#user-search', 'editor');
            $I->click('.search-btn');
            
            // Should filter results
            $I->see('editor');
            $I->dontSee('viewer');
        }
    }
}