<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use common\models\User;
use common\models\UserSearch;

/**
 * UserController implements the CRUD actions for User model.
 */
class UserController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'toggle-status' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all User models.
     * @return mixed
     */
    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        
        // Check if user can manage users
        if (!$user->canManageUsers()) {
            throw new ForbiddenHttpException('You do not have permission to manage users.');
        }

        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $user);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single User model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        
        $currentUser = Yii::$app->user->identity;
        if (!$currentUser->canManageUsers() && $currentUser->id !== $model->id) {
            throw new ForbiddenHttpException('You do not have permission to view this user.');
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new User model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $currentUser = Yii::$app->user->identity;
        
        if (!$currentUser->canManageUsers()) {
            throw new ForbiddenHttpException('You do not have permission to create users.');
        }

        $model = new User();
        $model->tenant_id = $currentUser->tenant_id;
        $model->status = User::STATUS_ACTIVE;

        if ($model->load(Yii::$app->request->post())) {
            // Set password if provided
            $password = Yii::$app->request->post('User')['password'] ?? null;
            if ($password) {
                $model->setPassword($password);
            }
            
            $model->generateAuthKey();
            $model->generateEmailVerificationToken();
            
            if ($model->save()) {
                // Assign RBAC role
                $auth = Yii::$app->authManager;
                $role = $auth->getRole($model->role);
                if ($role) {
                    $auth->assign($role, $model->id);
                }
                
                Yii::$app->session->setFlash('success', 'User created successfully.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing User model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $currentUser = Yii::$app->user->identity;
        
        // Check permissions
        if (!$currentUser->canManageUsers() && $currentUser->id !== $model->id) {
            throw new ForbiddenHttpException('You do not have permission to edit this user.');
        }

        // Non-admin users can only edit their own profile
        $isOwnProfile = $currentUser->id === $model->id;
        
        if ($model->load(Yii::$app->request->post())) {
            // Handle password change
            $password = Yii::$app->request->post('User')['password'] ?? null;
            if ($password) {
                $model->setPassword($password);
            }
            
            // Only admins can change roles
            if ($isOwnProfile && !$currentUser->canManageUsers()) {
                $model->role = $model->getOldAttribute('role'); // Restore original role
            }
            
            if ($model->save()) {
                // Update RBAC role if changed and user has permission
                if ($currentUser->canManageUsers()) {
                    $auth = Yii::$app->authManager;
                    $auth->revokeAll($model->id);
                    $role = $auth->getRole($model->role);
                    if ($role) {
                        $auth->assign($role, $model->id);
                    }
                }
                
                Yii::$app->session->setFlash('success', 'User updated successfully.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'isOwnProfile' => $isOwnProfile,
        ]);
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $currentUser = Yii::$app->user->identity;
        
        if (!$currentUser->canManageUsers()) {
            throw new ForbiddenHttpException('You do not have permission to delete users.');
        }
        
        // Prevent self-deletion
        if ($currentUser->id === $model->id) {
            Yii::$app->session->setFlash('error', 'You cannot delete your own account.');
            return $this->redirect(['index']);
        }

        // Revoke all RBAC assignments
        $auth = Yii::$app->authManager;
        $auth->revokeAll($model->id);
        
        $model->delete();
        Yii::$app->session->setFlash('success', 'User deleted successfully.');

        return $this->redirect(['index']);
    }

    /**
     * Toggle user status (active/inactive)
     * @param integer $id
     * @return mixed
     */
    public function actionToggleStatus($id)
    {
        $model = $this->findModel($id);
        $currentUser = Yii::$app->user->identity;
        
        if (!$currentUser->canManageUsers()) {
            throw new ForbiddenHttpException('You do not have permission to change user status.');
        }
        
        // Prevent self-deactivation
        if ($currentUser->id === $model->id) {
            Yii::$app->session->setFlash('error', 'You cannot change your own status.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->status = $model->status === User::STATUS_ACTIVE ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
        
        if ($model->save(false)) {
            $statusText = $model->status === User::STATUS_ACTIVE ? 'activated' : 'deactivated';
            Yii::$app->session->setFlash('success', "User {$statusText} successfully.");
        } else {
            Yii::$app->session->setFlash('error', 'Failed to change user status.');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * User profile page
     * @return mixed
     */
    public function actionProfile()
    {
        $model = Yii::$app->user->identity;
        
        if ($model->load(Yii::$app->request->post())) {
            // Handle password change
            $password = Yii::$app->request->post('User')['password'] ?? null;
            if ($password) {
                $model->setPassword($password);
            }
            
            // Don't allow role change in profile
            $model->role = $model->getOldAttribute('role');
            
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Profile updated successfully.');
                return $this->refresh();
            }
        }

        return $this->render('profile', [
            'model' => $model,
        ]);
    }

    /**
     * Finds the User model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return User the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        $currentUser = Yii::$app->user->identity;
        
        // Find user within current user's tenant
        if (($model = User::find()->where(['id' => $id, 'tenant_id' => $currentUser->tenant_id])->one()) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested user does not exist.');
    }
}