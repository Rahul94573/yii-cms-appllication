<?php

namespace common\components;

use Yii;
use yii\base\Behavior;
use yii\db\ActiveRecord;
use yii\db\ActiveQuery;
use yii\web\ForbiddenHttpException;

/**
 * TenantBehavior automatically handles tenant isolation for Active Record models.
 * 
 * This behavior:
 * - Automatically adds tenant_id to queries
 * - Validates tenant context on save operations
 * - Prevents cross-tenant data access
 */
class TenantBehavior extends Behavior
{
    /**
     * @var string The attribute name for tenant ID
     */
    public $tenantAttribute = 'tenant_id';

    /**
     * @var bool Whether to enforce tenant isolation strictly
     */
    public $strict = true;

    /**
     * @inheritdoc
     */
    public function events()
    {
        return [
            ActiveRecord::EVENT_BEFORE_INSERT => 'beforeSave',
            ActiveRecord::EVENT_BEFORE_UPDATE => 'beforeSave',
            ActiveRecord::EVENT_BEFORE_DELETE => 'beforeDelete',
            ActiveRecord::EVENT_INIT => 'afterInit',
        ];
    }

    /**
     * Initialize the behavior after the model is created
     */
    public function afterInit()
    {
        // Query filtering will be handled through the applyTenantFilter method
    }

    /**
     * Handle before save events to set and validate tenant context
     */
    public function beforeSave()
    {
        $owner = $this->owner;
        $currentTenantId = $this->getCurrentTenantId();

        // Set tenant_id for new records
        if ($owner->isNewRecord) {
            if (empty($owner->{$this->tenantAttribute})) {
                if ($currentTenantId === null) {
                    throw new ForbiddenHttpException('No tenant context available for creating records.');
                }
                $owner->{$this->tenantAttribute} = $currentTenantId;
            }
        }

        // Validate tenant context for existing records
        if (!$owner->isNewRecord && $this->strict) {
            $this->validateTenantAccess($owner->{$this->tenantAttribute});
        }

        // Validate tenant context for new records if tenant_id was manually set
        if ($owner->isNewRecord && !empty($owner->{$this->tenantAttribute}) && $this->strict) {
            $this->validateTenantAccess($owner->{$this->tenantAttribute});
        }
    }

    /**
     * Handle before delete events to validate tenant context
     */
    public function beforeDelete()
    {
        if ($this->strict) {
            $owner = $this->owner;
            $this->validateTenantAccess($owner->{$this->tenantAttribute});
        }
    }

    /**
     * Get the current tenant ID from the application context
     * @return int|null
     */
    protected function getCurrentTenantId()
    {
        if (Yii::$app->has('tenantManager')) {
            return Yii::$app->tenantManager->getCurrentTenantId();
        }

        // Fallback: try to get from user identity
        if (!Yii::$app->user->isGuest && property_exists(Yii::$app->user->identity, 'tenant_id')) {
            return Yii::$app->user->identity->tenant_id;
        }

        return null;
    }

    /**
     * Validate that the user has access to the specified tenant
     * @param int $tenantId
     * @throws ForbiddenHttpException
     */
    protected function validateTenantAccess($tenantId)
    {
        $currentTenantId = $this->getCurrentTenantId();
        
        if ($currentTenantId === null) {
            throw new ForbiddenHttpException('No tenant context available.');
        }

        if ($tenantId != $currentTenantId) {
            throw new ForbiddenHttpException('Access denied: Cross-tenant data access is not allowed.');
        }
    }

    /**
     * Apply tenant filtering to a query
     * @param ActiveQuery $query
     * @return ActiveQuery
     */
    public function applyTenantFilter($query)
    {
        $currentTenantId = $this->getCurrentTenantId();
        
        if ($currentTenantId !== null && $this->strict) {
            $query->andWhere([$this->tenantAttribute => $currentTenantId]);
        }
        
        return $query;
    }

    /**
     * Create a tenant-aware query for the owner model
     * @return ActiveQuery
     */
    public function findTenantAware()
    {
        $ownerClass = get_class($this->owner);
        $query = $ownerClass::find();
        return $this->applyTenantFilter($query);
    }
}