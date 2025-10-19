<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * RBAC initialization controller
 */
class RbacController extends Controller
{
    /**
     * Initialize RBAC roles and permissions
     */
    public function actionInit()
    {
        $auth = Yii::$app->authManager;
        
        // Remove all existing data
        $auth->removeAll();
        
        // Create permissions
        $manageUsers = $auth->createPermission('manageUsers');
        $manageUsers->description = 'Manage users within tenant';
        $auth->add($manageUsers);
        
        $manageContent = $auth->createPermission('manageContent');
        $manageContent->description = 'Create and edit content';
        $auth->add($manageContent);
        
        $manageOwnContent = $auth->createPermission('manageOwnContent');
        $manageOwnContent->description = 'Create and edit own content';
        $auth->add($manageOwnContent);
        
        $manageFiles = $auth->createPermission('manageFiles');
        $manageFiles->description = 'Upload and manage files';
        $auth->add($manageFiles);
        
        $viewContent = $auth->createPermission('viewContent');
        $viewContent->description = 'View published content';
        $auth->add($viewContent);
        
        $viewFiles = $auth->createPermission('viewFiles');
        $viewFiles->description = 'View files';
        $auth->add($viewFiles);
        
        $viewUsers = $auth->createPermission('viewUsers');
        $viewUsers->description = 'View users';
        $auth->add($viewUsers);
        
        $viewAuditLogs = $auth->createPermission('viewAuditLogs');
        $viewAuditLogs->description = 'View audit logs';
        $auth->add($viewAuditLogs);
        
        $manageTenant = $auth->createPermission('manageTenant');
        $manageTenant->description = 'Manage tenant settings';
        $auth->add($manageTenant);
        
        // Create roles
        $viewer = $auth->createRole('viewer');
        $viewer->description = 'Viewer - can only view published content';
        $auth->add($viewer);
        $auth->addChild($viewer, $viewContent);
        $auth->addChild($viewer, $viewFiles);
        $auth->addChild($viewer, $viewUsers);
        $auth->addChild($viewer, $manageOwnContent);
        
        $editor = $auth->createRole('editor');
        $editor->description = 'Editor - can create and edit content';
        $auth->add($editor);
        $auth->addChild($editor, $viewer);
        $auth->addChild($editor, $manageContent);
        $auth->addChild($editor, $manageFiles);
        
        $admin = $auth->createRole('admin');
        $admin->description = 'Admin - full access within tenant';
        $auth->add($admin);
        $auth->addChild($admin, $editor);
        $auth->addChild($admin, $manageUsers);
        $auth->addChild($admin, $viewAuditLogs);
        $auth->addChild($admin, $manageTenant);
        
        $this->stdout("RBAC initialization completed successfully.\n");
        
        return ExitCode::OK;
    }
    
    /**
     * Assign role to user
     * @param int $userId
     * @param string $role
     */
    public function actionAssign($userId, $role)
    {
        $auth = Yii::$app->authManager;
        
        $roleObject = $auth->getRole($role);
        if (!$roleObject) {
            $this->stderr("Role '{$role}' not found.\n");
            return ExitCode::DATAERR;
        }
        
        $user = \common\models\User::findOne($userId);
        if (!$user) {
            $this->stderr("User with ID '{$userId}' not found.\n");
            return ExitCode::DATAERR;
        }
        
        if ($auth->assign($roleObject, $userId)) {
            $this->stdout("Role '{$role}' assigned to user '{$user->username}' successfully.\n");
            return ExitCode::OK;
        } else {
            $this->stderr("Failed to assign role '{$role}' to user '{$user->username}'.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
    
    /**
     * Revoke role from user
     * @param int $userId
     * @param string $role
     */
    public function actionRevoke($userId, $role)
    {
        $auth = Yii::$app->authManager;
        
        $roleObject = $auth->getRole($role);
        if (!$roleObject) {
            $this->stderr("Role '{$role}' not found.\n");
            return ExitCode::DATAERR;
        }
        
        $user = \common\models\User::findOne($userId);
        if (!$user) {
            $this->stderr("User with ID '{$userId}' not found.\n");
            return ExitCode::DATAERR;
        }
        
        if ($auth->revoke($roleObject, $userId)) {
            $this->stdout("Role '{$role}' revoked from user '{$user->username}' successfully.\n");
            return ExitCode::OK;
        } else {
            $this->stderr("Failed to revoke role '{$role}' from user '{$user->username}'.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
}