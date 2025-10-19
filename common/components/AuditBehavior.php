<?php

namespace common\components;

use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use common\models\AuditLog;

/**
 * AuditBehavior automatically tracks all CRUD operations on models.
 * 
 * This behavior:
 * - Tracks all CRUD operations on models
 * - Captures user actions, data changes, IP address, and user agent
 * - Integrates with AuditLog model for centralized logging
 */
class AuditBehavior extends Behavior
{
    /**
     * @var array List of attributes to exclude from audit logging
     */
    public $excludeAttributes = ['created_at', 'updated_at', 'password_hash', 'auth_key', 'password_reset_token'];

    /**
     * @var bool Whether to log the changes in detail
     */
    public $logChanges = true;

    /**
     * @var bool Whether to log read operations (find queries)
     */
    public $logReads = false;

    /**
     * @inheritdoc
     */
    public function events()
    {
        return [
            ActiveRecord::EVENT_AFTER_INSERT => 'afterInsert',
            ActiveRecord::EVENT_AFTER_UPDATE => 'afterUpdate',
            ActiveRecord::EVENT_AFTER_DELETE => 'afterDelete',
        ];
    }

    /**
     * Handle after insert events
     */
    public function afterInsert()
    {
        $this->logActivity('create', $this->getModelData());
    }

    /**
     * Handle after update events
     */
    public function afterUpdate()
    {
        $changes = [];
        if ($this->logChanges) {
            $changes = $this->getChangedAttributes();
        }
        
        $this->logActivity('update', $changes);
    }

    /**
     * Handle after delete events
     */
    public function afterDelete()
    {
        $this->logActivity('delete', $this->getModelData());
    }

    /**
     * Log an activity to the audit log
     * @param string $action The action performed (create, update, delete)
     * @param array $data The data associated with the action
     */
    protected function logActivity($action, $data = [])
    {
        try {
            $owner = $this->owner;
            
            // Get current user and tenant information
            $userId = null;
            $tenantId = null;
            
            if (!Yii::$app->user->isGuest) {
                $userId = Yii::$app->user->id;
                if (property_exists(Yii::$app->user->identity, 'tenant_id')) {
                    $tenantId = Yii::$app->user->identity->tenant_id;
                }
            }

            // If no tenant from user, try to get from model
            if ($tenantId === null && $owner->hasAttribute('tenant_id')) {
                $tenantId = $owner->tenant_id;
            }

            // Get request information
            $ipAddress = $this->getClientIpAddress();
            $userAgent = $this->getUserAgent();

            // Create audit log entry
            $auditLog = new AuditLog();
            $auditLog->tenant_id = $tenantId;
            $auditLog->user_id = $userId;
            $auditLog->action = $action;
            $auditLog->model_class = get_class($owner);
            $auditLog->model_id = $owner->getPrimaryKey();
            $auditLog->changes = !empty($data) ? Json::encode($data) : null;
            $auditLog->ip_address = $ipAddress;
            $auditLog->user_agent = $userAgent;
            
            // Save without triggering behaviors to prevent infinite loops
            $auditLog->detachBehaviors();
            $auditLog->save(false);
            
        } catch (\Exception $e) {
            // Log the error but don't break the main operation
            Yii::error('Failed to create audit log entry: ' . $e->getMessage(), __CLASS__);
        }
    }

    /**
     * Get the changed attributes for update operations
     * @return array
     */
    protected function getChangedAttributes()
    {
        $owner = $this->owner;
        $changes = [];
        
        foreach ($owner->getDirtyAttributes() as $attribute => $newValue) {
            if (in_array($attribute, $this->excludeAttributes)) {
                continue;
            }
            
            $oldValue = $owner->getOldAttribute($attribute);
            $changes[$attribute] = [
                'old' => $oldValue,
                'new' => $newValue
            ];
        }
        
        return $changes;
    }

    /**
     * Get model data for create and delete operations
     * @return array
     */
    protected function getModelData()
    {
        $owner = $this->owner;
        $data = [];
        
        foreach ($owner->getAttributes() as $attribute => $value) {
            if (in_array($attribute, $this->excludeAttributes)) {
                continue;
            }
            $data[$attribute] = $value;
        }
        
        return $data;
    }

    /**
     * Get the client IP address
     * @return string|null
     */
    protected function getClientIpAddress()
    {
        if (Yii::$app instanceof \yii\web\Application) {
            return Yii::$app->request->getUserIP();
        }
        
        return null;
    }

    /**
     * Get the user agent string
     * @return string|null
     */
    protected function getUserAgent()
    {
        if (Yii::$app instanceof \yii\web\Application) {
            return Yii::$app->request->getUserAgent();
        }
        
        return null;
    }

    /**
     * Static method to log custom activities
     * @param string $action
     * @param string $description
     * @param array $additionalData
     */
    public static function logCustomActivity($action, $description, $additionalData = [])
    {
        try {
            $userId = null;
            $tenantId = null;
            
            if (!Yii::$app->user->isGuest) {
                $userId = Yii::$app->user->id;
                if (property_exists(Yii::$app->user->identity, 'tenant_id')) {
                    $tenantId = Yii::$app->user->identity->tenant_id;
                }
            }

            $auditLog = new AuditLog();
            $auditLog->tenant_id = $tenantId;
            $auditLog->user_id = $userId;
            $auditLog->action = $action;
            $auditLog->model_class = null;
            $auditLog->model_id = null;
            
            $logData = ['description' => $description];
            if (!empty($additionalData)) {
                $logData['data'] = $additionalData;
            }
            
            $auditLog->changes = Json::encode($logData);
            
            if (Yii::$app instanceof \yii\web\Application) {
                $auditLog->ip_address = Yii::$app->request->getUserIP();
                $auditLog->user_agent = Yii::$app->request->getUserAgent();
            }
            
            $auditLog->detachBehaviors();
            $auditLog->save(false);
            
        } catch (\Exception $e) {
            Yii::error('Failed to create custom audit log entry: ' . $e->getMessage(), __CLASS__);
        }
    }
}