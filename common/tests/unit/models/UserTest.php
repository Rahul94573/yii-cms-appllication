<?php

namespace common\tests\unit\models;

use Yii;
use common\models\User;
use common\models\Tenant;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;

/**
 * User model test
 */
class UserTest extends \Codeception\Test\Unit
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
            ],
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'user.php'
            ]
        ];
    }

    public function testValidation()
    {
        $user = new User();
        
        // Test required tenant_id
        verify($user->validate())->false();
        verify($user->errors)->arrayHasKey('tenant_id');
        
        // Test valid user
        $user->tenant_id = 1;
        $user->username = 'testuser';
        $user->email = 'test@example.com';
        verify($user->validate())->true();
    }

    public function testTenantValidation()
    {
        $user = new User();
        $user->username = 'testuser';
        $user->email = 'test@example.com';
        
        // Test invalid tenant_id
        $user->tenant_id = 999;
        verify($user->validate())->false();
        verify($user->errors)->arrayHasKey('tenant_id');
        
        // Test valid tenant_id
        $user->tenant_id = 1;
        verify($user->validate())->true();
    }

    public function testRoleValidation()
    {
        $user = new User();
        $user->tenant_id = 1;
        $user->username = 'testuser';
        $user->email = 'test@example.com';
        
        // Test invalid role
        $user->role = 'invalid_role';
        verify($user->validate())->false();
        verify($user->errors)->arrayHasKey('role');
        
        // Test valid roles
        $validRoles = [User::ROLE_ADMIN, User::ROLE_EDITOR, User::ROLE_VIEWER];
        foreach ($validRoles as $role) {
            $user->role = $role;
            verify($user->validate())->true();
        }
    }

    public function testDefaultRole()
    {
        $user = new User();
        $user->tenant_id = 1;
        $user->username = 'testuser';
        $user->email = 'test@example.com';
        $user->validate();
        
        verify($user->role)->equals(User::ROLE_VIEWER);
    }

    public function testFindByUsername()
    {
        // Test finding user with tenant context
        $user = User::findByUsername('bayer.hudson', 1);
        verify($user)->notNull();
        verify($user->tenant_id)->equals(1);
        
        // Test finding user in wrong tenant
        $user = User::findByUsername('bayer.hudson', 2);
        verify($user)->null();
        
        // Test finding user without tenant context
        $user = User::findByUsername('bayer.hudson');
        verify($user)->notNull();
    }

    public function testFindByUsernameGlobal()
    {
        $user = User::findByUsernameGlobal('bayer.hudson');
        verify($user)->notNull();
        verify($user->username)->equals('bayer.hudson');
    }

    public function testTenantIsolation()
    {
        $user1 = $this->tester->grabFixture('user', 0); // Tenant 1
        $user4 = $this->tester->grabFixture('user', 3); // Tenant 2
        
        verify($user1->tenant_id)->equals(1);
        verify($user4->tenant_id)->equals(2);
        verify($user1->validateTenantAccess(1))->true();
        verify($user1->validateTenantAccess(2))->false();
    }

    public function testRoleChecks()
    {
        $admin = $this->tester->grabFixture('user', 0);
        $editor = $this->tester->grabFixture('user', 1);
        $viewer = $this->tester->grabFixture('user', 2);
        
        // Test role checks
        verify($admin->isAdmin())->true();
        verify($admin->isEditor())->false();
        verify($admin->isViewer())->false();
        
        verify($editor->isAdmin())->false();
        verify($editor->isEditor())->true();
        verify($editor->isViewer())->false();
        
        verify($viewer->isAdmin())->false();
        verify($viewer->isEditor())->false();
        verify($viewer->isViewer())->true();
        
        // Test hasRole method
        verify($admin->hasRole(User::ROLE_ADMIN))->true();
        verify($editor->hasRole(User::ROLE_EDITOR))->true();
        verify($viewer->hasRole(User::ROLE_VIEWER))->true();
    }

    public function testPermissionChecks()
    {
        $admin = $this->tester->grabFixture('user', 0);
        $editor = $this->tester->grabFixture('user', 1);
        $viewer = $this->tester->grabFixture('user', 2);
        
        // Test user management permissions
        verify($admin->canManageUsers())->true();
        verify($editor->canManageUsers())->false();
        verify($viewer->canManageUsers())->false();
        
        // Test content management permissions
        verify($admin->canManageContent())->true();
        verify($editor->canManageContent())->true();
        verify($viewer->canManageContent())->false();
        
        // Test file management permissions
        verify($admin->canManageFiles())->true();
        verify($editor->canManageFiles())->true();
        verify($viewer->canManageFiles())->false();
    }

    public function testPasswordMethods()
    {
        $user = new User();
        $password = 'testpassword123';
        
        // Test password setting
        $user->setPassword($password);
        verify($user->password_hash)->notNull();
        verify($user->validatePassword($password))->true();
        verify($user->validatePassword('wrongpassword'))->false();
    }

    public function testAuthKeyGeneration()
    {
        $user = new User();
        $user->generateAuthKey();
        
        verify($user->auth_key)->notNull();
        verify(strlen($user->auth_key))->greaterThan(0);
        
        $authKey = $user->auth_key;
        verify($user->validateAuthKey($authKey))->true();
        verify($user->validateAuthKey('wrongkey'))->false();
    }

    public function testPasswordResetToken()
    {
        $user = new User();
        
        // Test token generation
        $user->generatePasswordResetToken();
        verify($user->password_reset_token)->notNull();
        verify(User::isPasswordResetTokenValid($user->password_reset_token))->true();
        
        // Test token removal
        $user->removePasswordResetToken();
        verify($user->password_reset_token)->null();
        
        // Test invalid token
        verify(User::isPasswordResetTokenValid(''))->false();
        verify(User::isPasswordResetTokenValid('invalid_token'))->false();
    }

    public function testEmailVerificationToken()
    {
        $user = new User();
        $user->generateEmailVerificationToken();
        
        verify($user->verification_token)->notNull();
        verify(strlen($user->verification_token))->greaterThan(0);
    }

    public function testTenantRelationship()
    {
        $user = $this->tester->grabFixture('user', 0);
        
        verify($user->getTenant())->isInstanceOf('yii\db\ActiveQuery');
        
        $tenant = $user->tenant;
        verify($tenant)->isInstanceOf(Tenant::class);
        verify($tenant->id)->equals($user->tenant_id);
    }

    public function testGetTenantUsers()
    {
        $user = $this->tester->grabFixture('user', 0);
        
        $tenantUsers = $user->getTenantUsers()->all();
        verify(count($tenantUsers))->equals(3); // 3 users in tenant 1
        
        foreach ($tenantUsers as $tenantUser) {
            verify($tenantUser->tenant_id)->equals($user->tenant_id);
        }
    }

    public function testFindIdentity()
    {
        $user = User::findIdentity(1);
        verify($user)->notNull();
        verify($user->id)->equals(1);
        verify($user->status)->equals(User::STATUS_ACTIVE);
        
        // Test with inactive user (none in fixtures, but test the logic)
        $nonExistent = User::findIdentity(999);
        verify($nonExistent)->null();
    }

    public function testRBACPermissions()
    {
        $auth = Yii::$app->authManager;
        
        // Test that RBAC roles exist
        verify($auth->getRole('admin'))->notNull();
        verify($auth->getRole('editor'))->notNull();
        verify($auth->getRole('viewer'))->notNull();
        
        // Test that RBAC permissions exist
        verify($auth->getPermission('manageUsers'))->notNull();
        verify($auth->getPermission('manageContent'))->notNull();
        verify($auth->getPermission('manageFiles'))->notNull();
        verify($auth->getPermission('viewContent'))->notNull();
        verify($auth->getPermission('viewFiles'))->notNull();
    }

    public function testRBACRoleAssignment()
    {
        $user = $this->tester->grabFixture('user', 0); // Admin user
        
        // Test role assignment
        $result = $user->assignRole(User::ROLE_ADMIN);
        verify($result)->true();
        verify($user->role)->equals(User::ROLE_ADMIN);
        
        // Test RBAC permission check
        verify($user->can('manageUsers'))->true();
        verify($user->can('manageContent'))->true();
        verify($user->can('manageFiles'))->true();
        verify($user->can('viewContent'))->true();
        verify($user->can('viewFiles'))->true();
    }

    public function testRBACEditorPermissions()
    {
        $user = $this->tester->grabFixture('user', 1); // Editor user
        
        // Assign editor role
        $user->assignRole(User::ROLE_EDITOR);
        
        // Test editor permissions
        verify($user->can('manageUsers'))->false();
        verify($user->can('manageContent'))->true();
        verify($user->can('manageFiles'))->true();
        verify($user->can('viewContent'))->true();
        verify($user->can('viewFiles'))->true();
        verify($user->can('viewUsers'))->true();
        verify($user->can('manageOwnContent'))->true();
    }

    public function testRBACViewerPermissions()
    {
        $user = $this->tester->grabFixture('user', 2); // Viewer user
        
        // Assign viewer role
        $user->assignRole(User::ROLE_VIEWER);
        
        // Test viewer permissions
        verify($user->can('manageUsers'))->false();
        verify($user->can('manageContent'))->false();
        verify($user->can('manageFiles'))->false();
        verify($user->can('viewContent'))->true();
        verify($user->can('viewFiles'))->true();
        verify($user->can('viewUsers'))->false();
        verify($user->can('manageOwnContent'))->false();
    }

    public function testRBACTenantAwareAccess()
    {
        $user1 = $this->tester->grabFixture('user', 0); // Tenant 1 admin
        $user4 = $this->tester->grabFixture('user', 3); // Tenant 2 admin
        
        // Assign admin roles
        $user1->assignRole(User::ROLE_ADMIN);
        $user4->assignRole(User::ROLE_ADMIN);
        
        // Both should have admin permissions
        verify($user1->can('manageUsers'))->true();
        verify($user4->can('manageUsers'))->true();
        
        // But tenant access should be isolated
        verify($user1->validateTenantAccess(1))->true();
        verify($user1->validateTenantAccess(2))->false();
        verify($user4->validateTenantAccess(1))->false();
        verify($user4->validateTenantAccess(2))->true();
    }

    public function testRBACModelAccess()
    {
        $user = $this->tester->grabFixture('user', 0); // Admin user
        $user->assignRole(User::ROLE_ADMIN);
        
        // Create a mock model with tenant_id
        $mockModel = new \stdClass();
        $mockModel->tenant_id = $user->tenant_id;
        
        // Test model access validation
        verify($user->validateModelAccess('manageContent', $mockModel))->true();
        
        // Test with wrong tenant
        $mockModel->tenant_id = 999;
        verify($user->validateModelAccess('manageContent', $mockModel))->false();
        
        // Test without permission
        $viewer = $this->tester->grabFixture('user', 2);
        $viewer->assignRole(User::ROLE_VIEWER);
        verify($viewer->validateModelAccess('manageContent', $mockModel))->false();
    }

    public function testRBACUnauthorizedAccess()
    {
        $user = $this->tester->grabFixture('user', 2); // Viewer user
        $user->assignRole(User::ROLE_VIEWER);
        
        // Test that viewer cannot access admin functions
        verify($user->can('manageUsers'))->false();
        verify($user->canManageUsersRBAC())->false();
        
        // Test that viewer cannot access editor functions
        verify($user->can('manageContent'))->false();
        verify($user->canManageContentRBAC())->false();
        verify($user->can('manageFiles'))->false();
        verify($user->canManageFilesRBAC())->false();
        
        // But can access viewer functions
        verify($user->can('viewContent'))->true();
        verify($user->canViewContent())->true();
        verify($user->can('viewFiles'))->true();
        verify($user->canViewFiles())->true();
    }
}