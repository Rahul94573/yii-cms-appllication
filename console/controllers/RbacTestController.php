<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use common\models\User;
use common\models\Tenant;

/**
 * RBAC Test Controller
 */
class RbacTestController extends Controller
{
    /**
     * Test RBAC functionality
     */
    public function actionTest()
    {
        echo "Testing RBAC functionality...\n";
        
        $auth = Yii::$app->authManager;
        
        // Check if roles exist
        $adminRole = $auth->getRole('admin');
        $editorRole = $auth->getRole('editor');
        $viewerRole = $auth->getRole('viewer');
        
        if (!$adminRole || !$editorRole || !$viewerRole) {
            echo "ERROR: RBAC roles not found. Please run migrations first.\n";
            return 1;
        }
        
        echo "✓ RBAC roles found: admin, editor, viewer\n";
        
        // Check permissions
        $permissions = ['manageUsers', 'manageContent', 'manageFiles', 'viewContent', 'viewFiles', 'viewUsers', 'manageOwnContent'];
        foreach ($permissions as $permission) {
            if (!$auth->getPermission($permission)) {
                echo "ERROR: Permission '$permission' not found.\n";
                return 1;
            }
        }
        
        echo "✓ All permissions found\n";
        
        // Test role hierarchy
        $adminPermissions = $auth->getPermissionsByRole('admin');
        $editorPermissions = $auth->getPermissionsByRole('editor');
        $viewerPermissions = $auth->getPermissionsByRole('viewer');
        
        echo "Admin permissions: " . count($adminPermissions) . "\n";
        echo "Editor permissions: " . count($editorPermissions) . "\n";
        echo "Viewer permissions: " . count($viewerPermissions) . "\n";
        
        // Test with a sample user (if exists)
        $user = User::findOne(1);
        if ($user) {
            echo "Testing with user ID 1 (role: {$user->role})\n";
            
            // Test permission checks
            echo "Can manage users: " . ($user->can('manageUsers') ? 'YES' : 'NO') . "\n";
            echo "Can manage content: " . ($user->can('manageContent') ? 'YES' : 'NO') . "\n";
            echo "Can view content: " . ($user->can('viewContent') ? 'YES' : 'NO') . "\n";
        } else {
            echo "No users found to test with.\n";
        }
        
        echo "RBAC test completed successfully!\n";
        return 0;
    }
}