<?php

namespace backend\controllers\api;

use Yii;
use yii\rest\ActiveController;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\Cors;
use yii\data\ActiveDataProvider;
use common\models\User;
use common\components\JwtAuth;

/**
 * User Management API Controller
 * 
 * Handles CRUD operations for user management with tenant isolation
 * and role-based access control.
 */
class UserController extends ActiveController
{
    public $modelClass = 'common\models\User';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Enable CORS for API access
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
                'Access-Control-Max-Age' => 86400,
            ],
        ];

        // Set response format to JSON
        $behaviors['contentNegotiator']['formats']['application/json'] = Response::FORMAT_JSON;
        
        // Configure JWT authentication
        $behaviors['authenticator'] = [
            'class' => JwtAuth::class,
            'except' => ['options'], // Allow OPTIONS without authentication
        ];

        return $behaviors;
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        $actions = parent::actions();
        
        // Disable default actions to implement custom logic
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        
        return $actions;
    }

    /**
     * {@inheritdoc}
     */
    protected function verbs()
    {
        return [
            'index' => ['GET'],
            'view' => ['GET'],
            'create' => ['POST'],
            'update' => ['PUT', 'PATCH'],
            'delete' => ['DELETE'],
        ];
    }

    /**
     * List users within current tenant
     * 
     * @return ActiveDataProvider
     * @throws ForbiddenHttpException
     */
    public function actionIndex()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can manage users
        if (!$currentUser->canManageUsersRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to manage users');
        }

        $query = User::find()
            ->where(['tenant_id' => $currentUser->tenant_id])
            ->andWhere(['!=', 'status', User::STATUS_DELETED]);

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => Yii::$app->request->get('per-page', 20),
            ],
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
            ],
        ]);
    }

    /**
     * View user details
     * 
     * @param integer $id User ID
     * @return array User data
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionView($id)
    {
        $currentUser = Yii::$app->user->identity;
        $user = $this->findModel($id);

        // Check if user can view users or if viewing own profile
        if (!$currentUser->canViewUsers() && $currentUser->id !== $user->id) {
            throw new ForbiddenHttpException('You do not have permission to view this user');
        }

        return [
            'success' => true,
            'data' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'status' => $user->status,
                'tenant_id' => $user->tenant_id,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'tenant' => $user->tenant ? [
                    'id' => $user->tenant->id,
                    'name' => $user->tenant->name,
                    'domain' => $user->tenant->domain,
                ] : null,
            ]
        ];
    }

    /**
     * Create new user
     * 
     * @return array Creation response
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionCreate()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can manage users
        if (!$currentUser->canManageUsersRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to create users');
        }

        $request = Yii::$app->request;
        $user = new User();
        
        // Set tenant context
        $user->tenant_id = $currentUser->tenant_id;
        
        // Load user data from request
        $user->username = $request->post('username');
        $user->email = $request->post('email');
        $user->role = $request->post('role', User::ROLE_VIEWER);
        $user->status = $request->post('status', User::STATUS_ACTIVE);
        
        $password = $request->post('password');
        if ($password) {
            $user->setPassword($password);
        }
        
        $user->generateAuthKey();

        // Validate role assignment permissions
        if (!$this->canAssignRole($currentUser, $user->role)) {
            throw new ForbiddenHttpException('You do not have permission to assign this role');
        }

        if ($user->save()) {
            return [
                'success' => true,
                'message' => 'User created successfully',
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'tenant_id' => $user->tenant_id,
                    'created_at' => $user->created_at,
                ]
            ];
        } else {
            throw new BadRequestHttpException('Failed to create user: ' . implode(', ', $user->getFirstErrors()));
        }
    }

    /**
     * Update existing user
     * 
     * @param integer $id User ID
     * @return array Update response
     * @throws NotFoundHttpException
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionUpdate($id)
    {
        $currentUser = Yii::$app->user->identity;
        $user = $this->findModel($id);

        // Check if user can manage users or updating own profile
        $canManageUsers = $currentUser->canManageUsersRBAC();
        $isOwnProfile = $currentUser->id === $user->id;
        
        if (!$canManageUsers && !$isOwnProfile) {
            throw new ForbiddenHttpException('You do not have permission to update this user');
        }

        $request = Yii::$app->request;
        
        // Update allowed fields based on permissions
        if ($canManageUsers) {
            // Admins can update all fields
            if ($request->post('username') !== null) {
                $user->username = $request->post('username');
            }
            if ($request->post('email') !== null) {
                $user->email = $request->post('email');
            }
            if ($request->post('role') !== null) {
                $newRole = $request->post('role');
                if (!$this->canAssignRole($currentUser, $newRole)) {
                    throw new ForbiddenHttpException('You do not have permission to assign this role');
                }
                $user->role = $newRole;
            }
            if ($request->post('status') !== null) {
                $user->status = $request->post('status');
            }
        } else {
            // Users can only update their own email
            if ($request->post('email') !== null) {
                $user->email = $request->post('email');
            }
        }
        
        // Password update (both admins and users can update passwords)
        $password = $request->post('password');
        if ($password) {
            $user->setPassword($password);
            $user->generateAuthKey();
        }

        if ($user->save()) {
            return [
                'success' => true,
                'message' => 'User updated successfully',
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'tenant_id' => $user->tenant_id,
                    'updated_at' => $user->updated_at,
                ]
            ];
        } else {
            throw new BadRequestHttpException('Failed to update user: ' . implode(', ', $user->getFirstErrors()));
        }
    }

    /**
     * Delete user (soft delete)
     * 
     * @param integer $id User ID
     * @return array Deletion response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionDelete($id)
    {
        $currentUser = Yii::$app->user->identity;
        $user = $this->findModel($id);

        // Check if user can manage users
        if (!$currentUser->canManageUsersRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to delete users');
        }

        // Prevent self-deletion
        if ($currentUser->id === $user->id) {
            throw new BadRequestHttpException('You cannot delete your own account');
        }

        // Soft delete by setting status
        $user->status = User::STATUS_DELETED;
        
        if ($user->save(false)) {
            return [
                'success' => true,
                'message' => 'User deleted successfully'
            ];
        } else {
            throw new BadRequestHttpException('Failed to delete user');
        }
    }

    /**
     * Handle OPTIONS requests for CORS
     * 
     * @return array Empty response for preflight requests
     */
    public function actionOptions()
    {
        return [];
    }

    /**
     * Find user model within tenant context
     * 
     * @param integer $id User ID
     * @return User User model
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $currentUser = Yii::$app->user->identity;
        
        $user = User::findOne([
            'id' => $id,
            'tenant_id' => $currentUser->tenant_id,
        ]);
        
        if ($user === null || $user->status === User::STATUS_DELETED) {
            throw new NotFoundHttpException('User not found');
        }
        
        return $user;
    }

    /**
     * Check if current user can assign specific role
     * 
     * @param User $currentUser Current user
     * @param string $role Role to assign
     * @return bool Whether role can be assigned
     */
    protected function canAssignRole($currentUser, $role)
    {
        // Only admins can assign admin role
        if ($role === User::ROLE_ADMIN && !$currentUser->isAdmin()) {
            return false;
        }
        
        // Admins can assign any role, editors and viewers cannot assign roles
        return $currentUser->isAdmin();
    }
}