<?php

use yii\db\Migration;

class m251018_102311_m241018_130000_setup_rbac_roles_and_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;

        // Create permissions
        $manageUsers = $auth->createPermission('manageUsers');
        $manageUsers->description = 'Manage users within tenant';
        $auth->add($manageUsers);

        $manageContent = $auth->createPermission('manageContent');
        $manageContent->description = 'Create, edit, and delete content';
        $auth->add($manageContent);

        $manageFiles = $auth->createPermission('manageFiles');
        $manageFiles->description = 'Upload, organize, and delete files';
        $auth->add($manageFiles);

        $viewContent = $auth->createPermission('viewContent');
        $viewContent->description = 'View published content';
        $auth->add($viewContent);

        $viewFiles = $auth->createPermission('viewFiles');
        $viewFiles->description = 'View and download files';
        $auth->add($viewFiles);

        $viewUsers = $auth->createPermission('viewUsers');
        $viewUsers->description = 'View user information';
        $auth->add($viewUsers);

        $manageOwnContent = $auth->createPermission('manageOwnContent');
        $manageOwnContent->description = 'Manage own content only';
        $auth->add($manageOwnContent);

        // Create roles
        $viewer = $auth->createRole('viewer');
        $viewer->description = 'Read-only access to published content and files';
        $auth->add($viewer);

        $editor = $auth->createRole('editor');
        $editor->description = 'Content creation/editing, file management, limited user viewing';
        $auth->add($editor);

        $admin = $auth->createRole('admin');
        $admin->description = 'Full access to tenant data, user management, system configuration';
        $auth->add($admin);

        // Assign permissions to roles
        
        // Viewer permissions
        $auth->addChild($viewer, $viewContent);
        $auth->addChild($viewer, $viewFiles);

        // Editor permissions (includes viewer permissions)
        $auth->addChild($editor, $viewer);
        $auth->addChild($editor, $manageContent);
        $auth->addChild($editor, $manageFiles);
        $auth->addChild($editor, $viewUsers);
        $auth->addChild($editor, $manageOwnContent);

        // Admin permissions (includes editor permissions)
        $auth->addChild($admin, $editor);
        $auth->addChild($admin, $manageUsers);

        echo "RBAC roles and permissions created successfully.\n";
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        // Remove all roles and permissions
        $auth->removeAll();

        echo "RBAC roles and permissions removed.\n";
    }
}
