<?php
namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use common\models\User;
use common\models\Tenant;

/**
 * User management controller
 */
class UserController extends Controller
{
    /**
     * List all users
     */
    public function actionList()
    {
        $users = User::find()->with('tenant')->all();
        $this->stdout("User List\n");
        $this->stdout("=========\n\n");
        
        foreach ($users as $user) {
            $this->stdout(sprintf(
                "ID: %d | Username: %s | Email: %s | Role: %s | Tenant: %s | Status: %s\n",
                $user->id,
                $user->username,
                $user->email,
                $user->role,
                $user->tenant ? $user->tenant->name : 'N/A',
                $user->status == User::STATUS_ACTIVE ? 'Active' : 'Inactive'
            ));
        }
        
        return ExitCode::OK;
    }

    /**
     * Create a new user
     * @param string $username
     * @param string $email
     * @param string $password
     * @param int $tenantId
     * @param string $role
     */
    public function actionCreate($username, $email, $password, $tenantId = null, $role = 'viewer')
    {
        // Get default tenant if not specified
        if (!$tenantId) {
            $tenant = Tenant::find()->where(['status' => 1])->one();
            if (!$tenant) {
                $this->stderr("No active tenant found.\n");
                return ExitCode::UNSPECIFIED_ERROR;
            }
            $tenantId = $tenant->id;
        }

        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->setPassword($password);
        $user->generateAuthKey();
        $user->generateEmailVerificationToken();
        $user->tenant_id = $tenantId;
        $user->role = $role;
        $user->status = User::STATUS_ACTIVE;

        if ($user->save()) {
            // Assign RBAC role
            $auth = Yii::$app->authManager;
            $rbacRole = $auth->getRole($role);
            if ($rbacRole) {
                $auth->assign($rbacRole, $user->id);
            }

            $this->stdout("User created successfully!\n");
            $this->stdout("ID: {$user->id}\n");
            $this->stdout("Username: {$user->username}\n");
            $this->stdout("Email: {$user->email}\n");
            $this->stdout("Role: {$user->role}\n");
            $this->stdout("Tenant ID: {$user->tenant_id}\n");
            return ExitCode::OK;
        } else {
            $this->stderr("Failed to create user:\n");
            foreach ($user->errors as $field => $errors) {
                $this->stderr("  {$field}: " . implode(', ', $errors) . "\n");
            }
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Test login credentials
     * @param string $username
     * @param string $password
     */
    public function actionTestLogin($username, $password)
    {
        $this->stdout("Testing login for username: {$username}\n");
        
        $user = User::findByUsernameGlobal($username);
        if (!$user) {
            $this->stderr("User not found.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("User found: {$user->username} (ID: {$user->id})\n");
        $this->stdout("Status: " . ($user->status == User::STATUS_ACTIVE ? 'Active' : 'Inactive') . "\n");
        $this->stdout("Role: {$user->role}\n");
        $this->stdout("Tenant: " . ($user->tenant ? $user->tenant->name : 'N/A') . "\n");

        if ($user->validatePassword($password)) {
            $this->stdout("✓ Password is correct!\n");
            return ExitCode::OK;
        } else {
            $this->stderr("✗ Password is incorrect.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Activate a user
     * @param string $username
     */
    public function actionActivate($username)
    {
        $user = User::findByUsernameGlobal($username);
        if (!$user) {
            $this->stderr("User not found.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $user->status = User::STATUS_ACTIVE;
        if ($user->save()) {
            $this->stdout("User {$username} activated successfully.\n");
            return ExitCode::OK;
        } else {
            $this->stderr("Failed to activate user.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
}