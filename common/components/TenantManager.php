<?php

namespace common\components;

use Yii;
use yii\base\Component;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use common\models\Tenant;

/**
 * TenantManager component manages tenant context throughout the application.
 * 
 * This component:
 * - Manages tenant context throughout application
 * - Implements methods for getting/setting current tenant
 * - Adds tenant access validation functionality
 */
class TenantManager extends Component
{
    /**
     * @var string Session key for storing current tenant ID
     */
    public $sessionKey = 'current_tenant_id';

    /**
     * @var int|null Current tenant ID
     */
    private $_currentTenantId;

    /**
     * @var Tenant|null Current tenant model
     */
    private $_currentTenant;

    /**
     * @var bool Whether tenant context is required for all operations
     */
    public $requireTenantContext = true;

    /**
     * Initialize the component
     */
    public function init()
    {
        parent::init();
        
        // Try to restore tenant context from session
        if (Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) {
            $this->restoreTenantFromSession();
        }
    }

    /**
     * Get the current tenant ID
     * @return int|null
     */
    public function getCurrentTenantId()
    {
        if ($this->_currentTenantId === null) {
            $this->_currentTenantId = $this->resolveTenantId();
        }
        
        return $this->_currentTenantId;
    }

    /**
     * Get the current tenant model
     * @return Tenant|null
     * @throws NotFoundHttpException
     */
    public function getCurrentTenant()
    {
        if ($this->_currentTenant === null) {
            $tenantId = $this->getCurrentTenantId();
            if ($tenantId !== null) {
                $this->_currentTenant = Tenant::findOne($tenantId);
                if ($this->_currentTenant === null) {
                    throw new NotFoundHttpException('Tenant not found.');
                }
            }
        }
        
        return $this->_currentTenant;
    }

    /**
     * Set the current tenant by ID
     * @param int $tenantId
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function setCurrentTenantId($tenantId)
    {
        if ($tenantId === null) {
            $this->_currentTenantId = null;
            $this->_currentTenant = null;
            $this->clearTenantFromSession();
            return;
        }

        // Validate tenant exists and is active
        $tenant = Tenant::findOne($tenantId);
        if ($tenant === null) {
            throw new NotFoundHttpException('Tenant not found.');
        }

        if ($tenant->status !== 1) {
            throw new ForbiddenHttpException('Tenant is not active.');
        }

        // Validate user has access to this tenant
        $this->validateTenantAccess($tenantId);

        $this->_currentTenantId = $tenantId;
        $this->_currentTenant = $tenant;
        
        // Store in session for persistence
        $this->storeTenantInSession($tenantId);
    }

    /**
     * Set the current tenant by model
     * @param Tenant $tenant
     */
    public function setCurrentTenant($tenant)
    {
        if ($tenant === null) {
            $this->setCurrentTenantId(null);
            return;
        }

        $this->setCurrentTenantId($tenant->id);
    }

    /**
     * Validate that the current user has access to the specified tenant
     * @param int $tenantId
     * @throws ForbiddenHttpException
     */
    public function validateTenantAccess($tenantId)
    {
        if (Yii::$app->user->isGuest) {
            throw new ForbiddenHttpException('Authentication required.');
        }

        $user = Yii::$app->user->identity;
        
        // Check if user belongs to the tenant
        if (property_exists($user, 'tenant_id') && $user->tenant_id != $tenantId) {
            throw new ForbiddenHttpException('Access denied: You do not have access to this tenant.');
        }
    }

    /**
     * Check if the current user has access to a specific tenant
     * @param int $tenantId
     * @return bool
     */
    public function hasAccessToTenant($tenantId)
    {
        try {
            $this->validateTenantAccess($tenantId);
            return true;
        } catch (ForbiddenHttpException $e) {
            return false;
        }
    }

    /**
     * Get all tenants accessible by the current user
     * @return Tenant[]
     */
    public function getAccessibleTenants()
    {
        if (Yii::$app->user->isGuest) {
            return [];
        }

        $user = Yii::$app->user->identity;
        
        // If user has tenant_id, return only that tenant
        if (property_exists($user, 'tenant_id') && $user->tenant_id) {
            $tenant = Tenant::findOne($user->tenant_id);
            return $tenant ? [$tenant] : [];
        }

        // For system administrators, return all active tenants
        if (Yii::$app->user->can('manageTenants')) {
            return Tenant::find()->where(['status' => 1])->all();
        }

        return [];
    }

    /**
     * Switch to a different tenant (if user has access)
     * @param int $tenantId
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function switchTenant($tenantId)
    {
        $this->setCurrentTenantId($tenantId);
        
        // Log the tenant switch
        if (class_exists('common\components\AuditBehavior')) {
            AuditBehavior::logCustomActivity(
                'tenant_switch',
                'User switched to tenant: ' . $tenantId,
                ['tenant_id' => $tenantId]
            );
        }
    }

    /**
     * Clear the current tenant context
     */
    public function clearTenantContext()
    {
        $this->_currentTenantId = null;
        $this->_currentTenant = null;
        $this->clearTenantFromSession();
    }

    /**
     * Resolve tenant ID from various sources
     * @return int|null
     */
    protected function resolveTenantId()
    {
        // First, try to get from user identity
        if (!Yii::$app->user->isGuest) {
            $user = Yii::$app->user->identity;
            if (property_exists($user, 'tenant_id') && $user->tenant_id) {
                return $user->tenant_id;
            }
        }

        // Then try session
        if (Yii::$app instanceof \yii\web\Application) {
            $sessionTenantId = Yii::$app->session->get($this->sessionKey);
            if ($sessionTenantId) {
                return $sessionTenantId;
            }
        }

        return null;
    }

    /**
     * Store tenant ID in session
     * @param int $tenantId
     */
    protected function storeTenantInSession($tenantId)
    {
        if (Yii::$app instanceof \yii\web\Application) {
            Yii::$app->session->set($this->sessionKey, $tenantId);
        }
    }

    /**
     * Clear tenant ID from session
     */
    protected function clearTenantFromSession()
    {
        if (Yii::$app instanceof \yii\web\Application) {
            Yii::$app->session->remove($this->sessionKey);
        }
    }

    /**
     * Restore tenant context from session
     */
    protected function restoreTenantFromSession()
    {
        $sessionTenantId = Yii::$app->session->get($this->sessionKey);
        if ($sessionTenantId) {
            try {
                // Validate the session tenant is still valid for the current user
                $this->validateTenantAccess($sessionTenantId);
                $this->_currentTenantId = $sessionTenantId;
            } catch (ForbiddenHttpException $e) {
                // Clear invalid session data
                $this->clearTenantFromSession();
            }
        }
    }

    /**
     * Check if tenant context is required and available
     * @throws ForbiddenHttpException
     */
    public function requireTenantContext()
    {
        if ($this->requireTenantContext && $this->getCurrentTenantId() === null) {
            throw new ForbiddenHttpException('Tenant context is required for this operation.');
        }
    }

    /**
     * Get tenant-specific configuration value
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getTenantConfig($key, $default = null)
    {
        $tenant = $this->getCurrentTenant();
        if ($tenant && $tenant->settings) {
            $settings = json_decode($tenant->settings, true);
            return isset($settings[$key]) ? $settings[$key] : $default;
        }
        
        return $default;
    }

    /**
     * Set tenant-specific configuration value
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public function setTenantConfig($key, $value)
    {
        $tenant = $this->getCurrentTenant();
        if ($tenant) {
            $settings = $tenant->settings ? json_decode($tenant->settings, true) : [];
            $settings[$key] = $value;
            $tenant->settings = json_encode($settings);
            return $tenant->save(false);
        }
        
        return false;
    }
}