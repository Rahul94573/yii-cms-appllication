<?php

namespace common\models;

use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * User model
 *
 * @property integer $id
 * @property string $username
 * @property string $password_hash
 * @property string $password_reset_token
 * @property string $verification_token
 * @property string $email
 * @property string $auth_key
 * @property integer $status
 * @property integer $tenant_id
 * @property string $role
 * @property integer $created_at
 * @property integer $updated_at
 * @property string $password write-only password
 *
 * @property Tenant $tenant
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    const ROLE_ADMIN = 'admin';
    const ROLE_EDITOR = 'editor';
    const ROLE_VIEWER = 'viewer';

    // Virtual properties for forms
    public $password;
    public $password_repeat;
    public $new_password;
    public $new_password_repeat;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        
        // Assign RBAC role when user is created or role is changed
        if ($insert || (isset($changedAttributes['role']) && $changedAttributes['role'] !== $this->role)) {
            $this->assignRole($this->role);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['status', 'default', 'value' => self::STATUS_INACTIVE],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],
            ['role', 'default', 'value' => 'viewer'],
            ['role', 'in', 'range' => ['admin', 'editor', 'viewer']],
            ['tenant_id', 'required'],
            ['tenant_id', 'integer'],
            ['tenant_id', 'exist', 'targetClass' => Tenant::class, 'targetAttribute' => 'id'],
            ['username', 'trim'],
            ['username', 'required'],
            ['username', 'string', 'min' => 2, 'max' => 255],
            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['password_hash', 'required'],
            ['auth_key', 'required'],
            ['created_at', 'integer'],
            ['updated_at', 'integer'],
            ['verification_token', 'string', 'max' => 255],
            
            // Virtual password fields for forms
            ['password', 'string', 'min' => 6],
            ['password_repeat', 'string', 'min' => 6],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'message' => 'Passwords do not match.'],
            ['new_password', 'string', 'min' => 6],
            ['new_password_repeat', 'string', 'min' => 6],
            ['new_password_repeat', 'compare', 'compareAttribute' => 'new_password', 'message' => 'New passwords do not match.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Gets query for associated tenant.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTenant()
    {
        return $this->hasOne(Tenant::class, ['id' => 'tenant_id']);
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        try {
            $key = Yii::$app->params['jwt.key'];
            $decoded = \Firebase\JWT\JWT::decode($token, new \Firebase\JWT\Key($key, 'HS256'));
            
            // Validate token structure
            if (!isset($decoded->sub) || !isset($decoded->tenant_id)) {
                return null;
            }

            // Find user by ID and validate tenant
            $user = static::findOne([
                'id' => $decoded->sub,
                'tenant_id' => $decoded->tenant_id,
                'status' => self::STATUS_ACTIVE
            ]);

            if (!$user) {
                return null;
            }

            // Validate token data matches user
            if ($user->username !== $decoded->username || $user->role !== $decoded->role) {
                return null;
            }

            return $user;
            
        } catch (\Exception $e) {
            Yii::error("JWT token validation failed: " . $e->getMessage(), __METHOD__);
            return null;
        }
    }

    /**
     * Finds user by username within tenant context
     *
     * @param string $username
     * @param integer $tenantId
     * @return static|null
     */
    public static function findByUsername($username, $tenantId = null)
    {
        $condition = ['username' => $username, 'status' => self::STATUS_ACTIVE];
        if ($tenantId !== null) {
            $condition['tenant_id'] = $tenantId;
        }
        return static::findOne($condition);
    }

    /**
     * Finds user by username (legacy method for backward compatibility)
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsernameGlobal($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Finds user by password reset token
     *
     * @param string $token password reset token
     * @return static|null
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'password_reset_token' => $token,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Finds user by verification email token
     *
     * @param string $token verify email token
     * @return static|null
     */
    public static function findByVerificationToken($token) {
        return static::findOne([
            'verification_token' => $token,
            'status' => self::STATUS_INACTIVE
        ]);
    }

    /**
     * Finds out if password reset token is valid
     *
     * @param string $token password reset token
     * @return bool
     */
    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }

        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire = Yii::$app->params['user.passwordResetTokenExpire'];
        return $timestamp + $expire >= time();
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->getPrimaryKey();
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    /**
     * Validates password
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Generates password hash from password and sets it to the model
     *
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    /**
     * Generates "remember me" authentication key
     */
    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    /**
     * Generates new password reset token
     */
    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Generates new token for email verification
     */
    public function generateEmailVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Removes password reset token
     */
    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    /**
     * Checks if user has specific role
     *
     * @param string $role
     * @return bool
     */
    public function hasRole($role)
    {
        return $this->role === $role;
    }

    /**
     * Checks if user is admin
     *
     * @return bool
     */
    public function isAdmin()
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Checks if user is editor
     *
     * @return bool
     */
    public function isEditor()
    {
        return $this->role === self::ROLE_EDITOR;
    }

    /**
     * Checks if user is viewer
     *
     * @return bool
     */
    public function isViewer()
    {
        return $this->role === self::ROLE_VIEWER;
    }

    /**
     * Checks if user can manage users (admin only)
     *
     * @return bool
     */
    public function canManageUsers()
    {
        return $this->canManageUsersRBAC();
    }

    /**
     * Checks if user can manage content (admin or editor)
     *
     * @return bool
     */
    public function canManageContent()
    {
        return $this->canManageContentRBAC();
    }

    /**
     * Checks if user can manage files (admin or editor)
     *
     * @return bool
     */
    public function canManageFiles()
    {
        return $this->canManageFilesRBAC();
    }

    /**
     * Gets users within the same tenant
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTenantUsers()
    {
        return static::find()->where(['tenant_id' => $this->tenant_id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Validates tenant access for the user
     *
     * @param integer $tenantId
     * @return bool
     */
    public function validateTenantAccess($tenantId)
    {
        return $this->tenant_id === $tenantId;
    }

    /**
     * Checks if user can perform specific action using RBAC
     *
     * @param string $permission
     * @param array $params
     * @return bool
     */
    public function can($permission, $params = [])
    {
        return Yii::$app->authManager->checkAccess($this->id, $permission, $params);
    }

    /**
     * Checks if user can manage users within their tenant
     *
     * @return bool
     */
    public function canManageUsersRBAC()
    {
        return $this->can('manageUsers');
    }

    /**
     * Checks if user can manage content within their tenant
     *
     * @return bool
     */
    public function canManageContentRBAC()
    {
        return $this->can('manageContent');
    }

    /**
     * Checks if user can manage files within their tenant
     *
     * @return bool
     */
    public function canManageFilesRBAC()
    {
        return $this->can('manageFiles');
    }

    /**
     * Checks if user can view content
     *
     * @return bool
     */
    public function canViewContent()
    {
        return $this->can('viewContent');
    }

    /**
     * Checks if user can view files
     *
     * @return bool
     */
    public function canViewFiles()
    {
        return $this->can('viewFiles');
    }

    /**
     * Checks if user can view other users
     *
     * @return bool
     */
    public function canViewUsers()
    {
        return $this->can('viewUsers');
    }

    /**
     * Checks if user can manage their own content
     *
     * @param Content $content
     * @return bool
     */
    public function canManageOwnContent($content = null)
    {
        if ($content && $content->author_id !== $this->id) {
            return false;
        }
        return $this->can('manageOwnContent');
    }

    /**
     * Assigns RBAC role to user
     *
     * @param string $roleName
     * @return bool
     */
    public function assignRole($roleName)
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);
        
        if (!$role) {
            return false;
        }

        // Remove existing role assignments
        $auth->revokeAll($this->id);
        
        // Assign new role
        $auth->assign($role, $this->id);
        
        // Update role in user model
        $this->role = $roleName;
        return $this->save(false);
    }



    /**
     * Validates model access for specific operations
     *
     * @param string $operation
     * @param ActiveRecord $model
     * @return bool
     */
    public function validateModelAccess($operation, $model = null)
    {
        switch ($operation) {
            case 'manageContent':
                return $this->canManageContent();
            case 'manageOwnContent':
                return $this->canManageOwnContent($model);
            case 'manageFiles':
                return $this->canManageFiles();
            case 'manageUsers':
                return $this->canManageUsers();
            default:
                return false;
        }
    }


}
