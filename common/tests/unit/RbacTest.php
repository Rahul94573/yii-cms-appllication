<?php

namespace common\tests\unit;

use Yii;
use Codeception\Test\Unit;

/**
 * RBAC System Test
 */
class RbacTest extends Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    public function testRBACRolesExist()
    {
        $auth = Yii::$app->authManager;
        
        // Test that RBAC roles exist
        $this->assertNotNull($auth->getRole('admin'), 'Admin role should exist');
        $this->assertNotNull($auth->getRole('editor'), 'Editor role should exist');
        $this->assertNotNull($auth->getRole('viewer'), 'Viewer role should exist');
    }

    public function testRBACPermissionsExist()
    {
        $auth = Yii::$app->authManager;
        
        // Test that RBAC permissions exist
        $this->assertNotNull($auth->getPermission('manageUsers'), 'manageUsers permission should exist');
        $this->assertNotNull($auth->getPermission('manageContent'), 'manageContent permission should exist');
        $this->assertNotNull($auth->getPermission('manageFiles'), 'manageFiles permission should exist');
        $this->assertNotNull($auth->getPermission('viewContent'), 'viewContent permission should exist');
        $this->assertNotNull($auth->getPermission('viewFiles'), 'viewFiles permission should exist');
        $this->assertNotNull($auth->getPermission('viewUsers'), 'viewUsers permission should exist');
        $this->assertNotNull($auth->getPermission('manageOwnContent'), 'manageOwnContent permission should exist');
    }

    public function testRBACRoleHierarchy()
    {
        $auth = Yii::$app->authManager;
        
        // Test admin role permissions
        $adminPermissions = $auth->getPermissionsByRole('admin');
        $this->assertGreaterThan(5, count($adminPermissions), 'Admin should have multiple permissions');
        
        // Test editor role permissions
        $editorPermissions = $auth->getPermissionsByRole('editor');
        $this->assertGreaterThan(3, count($editorPermissions), 'Editor should have multiple permissions');
        $this->assertLessThan(count($adminPermissions), count($editorPermissions), 'Editor should have fewer permissions than admin');
        
        // Test viewer role permissions
        $viewerPermissions = $auth->getPermissionsByRole('viewer');
        $this->assertGreaterThan(0, count($viewerPermissions), 'Viewer should have some permissions');
        $this->assertLessThan(count($editorPermissions), count($viewerPermissions), 'Viewer should have fewer permissions than editor');
    }

    public function testRBACPermissionAssignments()
    {
        $auth = Yii::$app->authManager;
        
        // Test that admin has manageUsers permission
        $adminRole = $auth->getRole('admin');
        $manageUsersPermission = $auth->getPermission('manageUsers');
        $this->assertTrue($auth->hasChild($adminRole, $manageUsersPermission), 'Admin should have manageUsers permission');
        
        // Test that editor does NOT have manageUsers permission
        $editorRole = $auth->getRole('editor');
        $this->assertFalse($auth->hasChild($editorRole, $manageUsersPermission), 'Editor should NOT have manageUsers permission');
        
        // Test that editor has manageContent permission
        $manageContentPermission = $auth->getPermission('manageContent');
        $this->assertTrue($auth->hasChild($editorRole, $manageContentPermission), 'Editor should have manageContent permission');
        
        // Test that viewer does NOT have manageContent permission
        $viewerRole = $auth->getRole('viewer');
        $this->assertFalse($auth->hasChild($viewerRole, $manageContentPermission), 'Viewer should NOT have manageContent permission');
        
        // Test that viewer has viewContent permission
        $viewContentPermission = $auth->getPermission('viewContent');
        $this->assertTrue($auth->hasChild($viewerRole, $viewContentPermission), 'Viewer should have viewContent permission');
    }

    public function testRBACRoleInheritance()
    {
        $auth = Yii::$app->authManager;
        
        $adminRole = $auth->getRole('admin');
        $editorRole = $auth->getRole('editor');
        $viewerRole = $auth->getRole('viewer');
        
        // Test role inheritance hierarchy
        $this->assertTrue($auth->hasChild($adminRole, $editorRole), 'Admin should inherit from editor');
        $this->assertTrue($auth->hasChild($editorRole, $viewerRole), 'Editor should inherit from viewer');
        
        // Test transitive inheritance
        $viewContentPermission = $auth->getPermission('viewContent');
        $this->assertTrue($auth->hasChild($adminRole, $viewContentPermission), 'Admin should have viewContent through inheritance');
    }
}