<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Json;

/**
 * AuditLog model
 *
 * @property integer $id
 * @property integer $tenant_id
 * @property integer $user_id
 * @property string $action
 * @property string $model_class
 * @property integer $model_id
 * @property string $changes
 * @property string $ip_address
 * @property string $user_agent
 * @property integer $created_at
 *
 * @property Tenant $tenant
 * @property User $user
 */
class AuditLog extends ActiveRecord
{
    // Action types
    const ACTION_LOGIN = 'login';
    const ACTION_LOGOUT = 'logout';
    const ACTION_CREATE = 'create';
    const ACTION_UPDATE = 'update';
    const ACTION_DELETE = 'delete';
    const ACTION_VIEW = 'view';
    const ACTION_UPLOAD = 'upload';
    const ACTION_DOWNLOAD = 'download';
    const ACTION_ROLE_CHANGE = 'role_change';
    const ACTION_STATUS_CHANGE = 'status_change';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%audit_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['action', 'created_at'], 'required'],
            [['tenant_id', 'user_id', 'model_id', 'created_at'], 'integer'],
            [['tenant_id'], 'exist', 'targetClass' => Tenant::class, 'targetAttribute' => 'id'],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
            [['action'], 'string', 'max' => 50],
            [['model_class'], 'string', 'max' => 255],
            [['ip_address'], 'string', 'max' => 45],
            [['changes', 'user_agent'], 'string'],
            [['action'], 'in', 'range' => [
                self::ACTION_LOGIN, self::ACTION_LOGOUT, self::ACTION_CREATE, 
                self::ACTION_UPDATE, self::ACTION_DELETE, self::ACTION_VIEW,
                self::ACTION_UPLOAD, self::ACTION_DOWNLOAD, self::ACTION_ROLE_CHANGE,
                self::ACTION_STATUS_CHANGE
            ]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tenant_id' => 'Tenant ID',
            'user_id' => 'User ID',
            'action' => 'Action',
            'model_class' => 'Model Class',
            'model_id' => 'Model ID',
            'changes' => 'Changes',
            'ip_address' => 'IP Address',
            'user_agent' => 'User Agent',
            'created_at' => 'Created At',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($insert) {
                $this->created_at = time();
                
                // Auto-populate IP address and user agent if not set
                if (empty($this->ip_address) && !empty(Yii::$app->request)) {
                    $this->ip_address = Yii::$app->request->getUserIP();
                }
                
                if (empty($this->user_agent) && !empty(Yii::$app->request)) {
                    $this->user_agent = Yii::$app->request->getUserAgent();
                }
            }
            return true;
        }
        return false;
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
     * Gets query for associated user.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Creates an audit log entry
     *
     * @param string $action
     * @param integer $tenantId
     * @param integer $userId
     * @param string $modelClass
     * @param integer $modelId
     * @param array $changes
     * @return static
     */
    public static function log($action, $tenantId = null, $userId = null, $modelClass = null, $modelId = null, $changes = [])
    {
        $log = new static();
        $log->action = $action;
        $log->tenant_id = $tenantId;
        $log->user_id = $userId;
        $log->model_class = $modelClass;
        $log->model_id = $modelId;
        
        if (!empty($changes)) {
            $log->changes = Json::encode($changes);
        }
        
        $log->save();
        return $log;
    }

    /**
     * Logs user authentication events
     *
     * @param string $action
     * @param User $user
     * @return static
     */
    public static function logAuth($action, $user = null)
    {
        $tenantId = $user ? $user->tenant_id : null;
        $userId = $user ? $user->id : null;
        
        return static::log($action, $tenantId, $userId);
    }

    /**
     * Logs model CRUD operations
     *
     * @param string $action
     * @param ActiveRecord $model
     * @param array $changes
     * @return static
     */
    public static function logModel($action, $model, $changes = [])
    {
        $tenantId = null;
        $userId = null;
        
        // Try to get tenant and user context
        if ($model->hasAttribute('tenant_id')) {
            $tenantId = $model->tenant_id;
        }
        
        if (!Yii::$app->user->isGuest) {
            $userId = Yii::$app->user->id;
            if (!$tenantId && property_exists(Yii::$app->user->identity, 'tenant_id')) {
                $tenantId = Yii::$app->user->identity->tenant_id;
            }
        }
        
        return static::log(
            $action,
            $tenantId,
            $userId,
            get_class($model),
            $model->getPrimaryKey(),
            $changes
        );
    }

    /**
     * Gets changes as array
     *
     * @return array
     */
    public function getChangesArray()
    {
        return $this->changes ? Json::decode($this->changes) : [];
    }

    /**
     * Sets changes from array
     *
     * @param array $changes
     */
    public function setChangesArray($changes)
    {
        $this->changes = Json::encode($changes);
    }

    /**
     * Gets audit logs for a specific tenant
     *
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function getByTenant($tenantId)
    {
        return static::find()->where(['tenant_id' => $tenantId])->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Gets audit logs for a specific user
     *
     * @param integer $userId
     * @return \yii\db\ActiveQuery
     */
    public static function getByUser($userId)
    {
        return static::find()->where(['user_id' => $userId])->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Gets audit logs for a specific model
     *
     * @param string $modelClass
     * @param integer $modelId
     * @return \yii\db\ActiveQuery
     */
    public static function getByModel($modelClass, $modelId)
    {
        return static::find()
            ->where(['model_class' => $modelClass, 'model_id' => $modelId])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Searches audit logs with filters
     *
     * @param array $filters
     * @return \yii\db\ActiveQuery
     */
    public static function search($filters = [])
    {
        $query = static::find();
        
        if (!empty($filters['tenant_id'])) {
            $query->andWhere(['tenant_id' => $filters['tenant_id']]);
        }
        
        if (!empty($filters['user_id'])) {
            $query->andWhere(['user_id' => $filters['user_id']]);
        }
        
        if (!empty($filters['action'])) {
            $query->andWhere(['action' => $filters['action']]);
        }
        
        if (!empty($filters['model_class'])) {
            $query->andWhere(['model_class' => $filters['model_class']]);
        }
        
        if (!empty($filters['date_from'])) {
            $query->andWhere(['>=', 'created_at', strtotime($filters['date_from'])]);
        }
        
        if (!empty($filters['date_to'])) {
            $query->andWhere(['<=', 'created_at', strtotime($filters['date_to']) + 86399]); // End of day
        }
        
        if (!empty($filters['ip_address'])) {
            $query->andWhere(['like', 'ip_address', $filters['ip_address']]);
        }
        
        return $query->orderBy(['created_at' => SORT_DESC]);
    }

    /**
     * Gets action statistics for a tenant
     *
     * @param integer $tenantId
     * @param integer $days
     * @return array
     */
    public static function getActionStats($tenantId, $days = 30)
    {
        $fromDate = time() - ($days * 86400);
        
        return static::find()
            ->select(['action', 'COUNT(*) as count'])
            ->where(['tenant_id' => $tenantId])
            ->andWhere(['>=', 'created_at', $fromDate])
            ->groupBy('action')
            ->asArray()
            ->all();
    }

    /**
     * Gets user activity statistics for a tenant
     *
     * @param integer $tenantId
     * @param integer $days
     * @return array
     */
    public static function getUserActivityStats($tenantId, $days = 30)
    {
        $fromDate = time() - ($days * 86400);
        
        return static::find()
            ->select(['user_id', 'COUNT(*) as count'])
            ->where(['tenant_id' => $tenantId])
            ->andWhere(['>=', 'created_at', $fromDate])
            ->andWhere(['IS NOT', 'user_id', null])
            ->groupBy('user_id')
            ->with('user')
            ->asArray()
            ->all();
    }

    /**
     * Gets recent activity for a tenant
     *
     * @param integer $tenantId
     * @param integer $limit
     * @return \yii\db\ActiveQuery
     */
    public static function getRecentActivity($tenantId, $limit = 50)
    {
        return static::find()
            ->where(['tenant_id' => $tenantId])
            ->with(['user'])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit);
    }

    /**
     * Gets formatted action name
     *
     * @return string
     */
    public function getActionName()
    {
        $actions = [
            self::ACTION_LOGIN => 'Login',
            self::ACTION_LOGOUT => 'Logout',
            self::ACTION_CREATE => 'Create',
            self::ACTION_UPDATE => 'Update',
            self::ACTION_DELETE => 'Delete',
            self::ACTION_VIEW => 'View',
            self::ACTION_UPLOAD => 'Upload',
            self::ACTION_DOWNLOAD => 'Download',
            self::ACTION_ROLE_CHANGE => 'Role Change',
            self::ACTION_STATUS_CHANGE => 'Status Change',
        ];
        
        return $actions[$this->action] ?? $this->action;
    }

    /**
     * Gets formatted model name
     *
     * @return string
     */
    public function getModelName()
    {
        if (empty($this->model_class)) {
            return '';
        }
        
        $parts = explode('\\', $this->model_class);
        return end($parts);
    }

    /**
     * Gets all available actions
     *
     * @return array
     */
    public static function getActions()
    {
        return [
            self::ACTION_LOGIN,
            self::ACTION_LOGOUT,
            self::ACTION_CREATE,
            self::ACTION_UPDATE,
            self::ACTION_DELETE,
            self::ACTION_VIEW,
            self::ACTION_UPLOAD,
            self::ACTION_DOWNLOAD,
            self::ACTION_ROLE_CHANGE,
            self::ACTION_STATUS_CHANGE,
        ];
    }
}