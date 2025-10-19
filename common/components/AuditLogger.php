<?php

namespace common\components;

use Yii;
use yii\base\Component;
use yii\data\ActiveDataProvider;
use yii\helpers\Json;
use yii\helpers\ArrayHelper;
use common\models\AuditLog;

/**
 * AuditLogger component provides centralized audit logging functionality.
 * 
 * This component:
 * - Implements centralized audit logging functionality
 * - Adds methods for logging, searching, and exporting audit data
 * - Integrates with existing audit logging infrastructure
 */
class AuditLogger extends Component
{
    /**
     * @var array Default actions to log
     */
    public $defaultActions = ['create', 'update', 'delete', 'login', 'logout', 'view'];

    /**
     * @var bool Whether to automatically log user authentication events
     */
    public $logAuthEvents = true;

    /**
     * @var int Maximum number of audit log entries to keep per tenant (0 = unlimited)
     */
    public $maxEntriesPerTenant = 10000;

    /**
     * @var int Number of days to keep audit logs (0 = unlimited)
     */
    public $retentionDays = 365;

    /**
     * Log an activity
     * @param string $action The action performed
     * @param string|null $description Optional description
     * @param array $data Additional data to log
     * @param string|null $modelClass Model class name if applicable
     * @param int|null $modelId Model ID if applicable
     * @return bool
     */
    public function log($action, $description = null, $data = [], $modelClass = null, $modelId = null)
    {
        try {
            $auditLog = new AuditLog();
            
            // Get current user and tenant information
            $userId = null;
            $tenantId = null;
            
            if (!Yii::$app->user->isGuest) {
                $userId = Yii::$app->user->id;
                if (property_exists(Yii::$app->user->identity, 'tenant_id')) {
                    $tenantId = Yii::$app->user->identity->tenant_id;
                }
            }

            // Try to get tenant from TenantManager if available
            if ($tenantId === null && Yii::$app->has('tenantManager')) {
                $tenantId = Yii::$app->tenantManager->getCurrentTenantId();
            }

            $auditLog->tenant_id = $tenantId;
            $auditLog->user_id = $userId;
            $auditLog->action = $action;
            $auditLog->model_class = $modelClass;
            $auditLog->model_id = $modelId;

            // Prepare changes data
            $changes = [];
            if ($description) {
                $changes['description'] = $description;
            }
            if (!empty($data)) {
                $changes['data'] = $data;
            }

            $auditLog->changes = !empty($changes) ? Json::encode($changes) : null;

            // Get request information
            if (Yii::$app instanceof \yii\web\Application) {
                $auditLog->ip_address = Yii::$app->request->getUserIP();
                $auditLog->user_agent = Yii::$app->request->getUserAgent();
            }

            // Save without triggering behaviors to prevent infinite loops
            $auditLog->detachBehaviors();
            return $auditLog->save(false);

        } catch (\Exception $e) {
            Yii::error('Failed to create audit log entry: ' . $e->getMessage(), __CLASS__);
            return false;
        }
    }

    /**
     * Log user authentication events
     * @param string $action 'login' or 'logout'
     * @param int|null $userId
     * @param bool $success Whether the action was successful
     * @param array $additionalData
     * @return bool
     */
    public function logAuthEvent($action, $userId = null, $success = true, $additionalData = [])
    {
        if (!$this->logAuthEvents) {
            return true;
        }

        $description = ucfirst($action) . ($success ? ' successful' : ' failed');
        $data = array_merge([
            'success' => $success,
            'timestamp' => time(),
        ], $additionalData);

        return $this->log($action, $description, $data, 'User', $userId);
    }

    /**
     * Log model changes
     * @param \yii\db\ActiveRecord $model
     * @param string $action
     * @param array $changes
     * @return bool
     */
    public function logModelChange($model, $action, $changes = [])
    {
        $modelClass = get_class($model);
        $modelId = $model->getPrimaryKey();
        
        $description = ucfirst($action) . ' ' . $modelClass;
        
        return $this->log($action, $description, $changes, $modelClass, $modelId);
    }

    /**
     * Search audit logs with filters
     * @param array $filters Search filters
     * @return ActiveDataProvider
     */
    public function search($filters = [])
    {
        $query = AuditLog::find();

        // Apply tenant filtering
        $tenantId = $this->getCurrentTenantId();
        if ($tenantId !== null) {
            $query->andWhere(['tenant_id' => $tenantId]);
        }

        // Apply filters
        if (isset($filters['user_id']) && $filters['user_id']) {
            $query->andWhere(['user_id' => $filters['user_id']]);
        }

        if (isset($filters['action']) && $filters['action']) {
            if (is_array($filters['action'])) {
                $query->andWhere(['in', 'action', $filters['action']]);
            } else {
                $query->andWhere(['action' => $filters['action']]);
            }
        }

        if (isset($filters['model_class']) && $filters['model_class']) {
            $query->andWhere(['model_class' => $filters['model_class']]);
        }

        if (isset($filters['model_id']) && $filters['model_id']) {
            $query->andWhere(['model_id' => $filters['model_id']]);
        }

        if (isset($filters['ip_address']) && $filters['ip_address']) {
            $query->andWhere(['like', 'ip_address', $filters['ip_address']]);
        }

        // Date range filters
        if (isset($filters['date_from']) && $filters['date_from']) {
            $dateFrom = is_string($filters['date_from']) ? strtotime($filters['date_from']) : $filters['date_from'];
            $query->andWhere(['>=', 'created_at', $dateFrom]);
        }

        if (isset($filters['date_to']) && $filters['date_to']) {
            $dateTo = is_string($filters['date_to']) ? strtotime($filters['date_to']) : $filters['date_to'];
            $query->andWhere(['<=', 'created_at', $dateTo]);
        }

        // Text search in changes
        if (isset($filters['search']) && $filters['search']) {
            $query->andWhere(['like', 'changes', $filters['search']]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
                'attributes' => [
                    'created_at',
                    'action',
                    'user_id',
                    'model_class',
                    'ip_address',
                ],
            ],
            'pagination' => [
                'pageSize' => isset($filters['pageSize']) ? $filters['pageSize'] : 20,
            ],
        ]);
    }

    /**
     * Get audit statistics for current tenant
     * @param array $filters Optional filters
     * @return array
     */
    public function getStatistics($filters = [])
    {
        $query = AuditLog::find();

        // Apply tenant filtering
        $tenantId = $this->getCurrentTenantId();
        if ($tenantId !== null) {
            $query->andWhere(['tenant_id' => $tenantId]);
        }

        // Apply date range if specified
        if (isset($filters['date_from'])) {
            $dateFrom = is_string($filters['date_from']) ? strtotime($filters['date_from']) : $filters['date_from'];
            $query->andWhere(['>=', 'created_at', $dateFrom]);
        }

        if (isset($filters['date_to'])) {
            $dateTo = is_string($filters['date_to']) ? strtotime($filters['date_to']) : $filters['date_to'];
            $query->andWhere(['<=', 'created_at', $dateTo]);
        }

        $statistics = [
            'total_entries' => $query->count(),
            'actions' => [],
            'users' => [],
            'models' => [],
            'daily_activity' => [],
        ];

        // Action statistics
        $actionStats = $query->select(['action', 'COUNT(*) as count'])
            ->groupBy('action')
            ->asArray()
            ->all();
        
        $statistics['actions'] = ArrayHelper::map($actionStats, 'action', 'count');

        // User statistics (top 10)
        $userStats = $query->select(['user_id', 'COUNT(*) as count'])
            ->where(['not', ['user_id' => null]])
            ->groupBy('user_id')
            ->orderBy(['count' => SORT_DESC])
            ->limit(10)
            ->asArray()
            ->all();
        
        $statistics['users'] = ArrayHelper::map($userStats, 'user_id', 'count');

        // Model statistics
        $modelStats = $query->select(['model_class', 'COUNT(*) as count'])
            ->where(['not', ['model_class' => null]])
            ->groupBy('model_class')
            ->asArray()
            ->all();
        
        $statistics['models'] = ArrayHelper::map($modelStats, 'model_class', 'count');

        // Daily activity for last 30 days
        $thirtyDaysAgo = time() - (30 * 24 * 60 * 60);
        $dailyStats = AuditLog::find()
            ->select(['DATE(FROM_UNIXTIME(created_at)) as date', 'COUNT(*) as count'])
            ->where(['>=', 'created_at', $thirtyDaysAgo]);
        
        if ($tenantId !== null) {
            $dailyStats->andWhere(['tenant_id' => $tenantId]);
        }
        
        $dailyStats = $dailyStats->groupBy('DATE(FROM_UNIXTIME(created_at))')
            ->orderBy(['date' => SORT_ASC])
            ->asArray()
            ->all();
        
        $statistics['daily_activity'] = ArrayHelper::map($dailyStats, 'date', 'count');

        return $statistics;
    }

    /**
     * Export audit logs to CSV
     * @param array $filters Search filters
     * @return string CSV content
     */
    public function exportToCsv($filters = [])
    {
        $dataProvider = $this->search($filters);
        $dataProvider->pagination = false; // Get all records

        $csv = [];
        $csv[] = ['Date', 'User ID', 'Action', 'Model', 'Model ID', 'IP Address', 'User Agent', 'Changes'];

        foreach ($dataProvider->getModels() as $log) {
            $csv[] = [
                date('Y-m-d H:i:s', $log->created_at),
                $log->user_id,
                $log->action,
                $log->model_class,
                $log->model_id,
                $log->ip_address,
                $log->user_agent,
                $log->changes,
            ];
        }

        // Convert to CSV string
        $output = '';
        foreach ($csv as $row) {
            $output .= '"' . implode('","', array_map('str_replace', array_fill(0, count($row), '"'), array_fill(0, count($row), '""'), $row)) . '"' . "\n";
        }

        return $output;
    }

    /**
     * Clean up old audit logs based on retention policy
     * @return int Number of deleted records
     */
    public function cleanup()
    {
        $deletedCount = 0;

        // Clean up by retention days
        if ($this->retentionDays > 0) {
            $cutoffTime = time() - ($this->retentionDays * 24 * 60 * 60);
            $deletedCount += AuditLog::deleteAll(['<', 'created_at', $cutoffTime]);
        }

        // Clean up by max entries per tenant
        if ($this->maxEntriesPerTenant > 0) {
            $tenants = AuditLog::find()
                ->select('tenant_id')
                ->where(['not', ['tenant_id' => null]])
                ->groupBy('tenant_id')
                ->column();

            foreach ($tenants as $tenantId) {
                $count = AuditLog::find()->where(['tenant_id' => $tenantId])->count();
                
                if ($count > $this->maxEntriesPerTenant) {
                    $excess = $count - $this->maxEntriesPerTenant;
                    $oldestIds = AuditLog::find()
                        ->select('id')
                        ->where(['tenant_id' => $tenantId])
                        ->orderBy(['created_at' => SORT_ASC])
                        ->limit($excess)
                        ->column();
                    
                    if (!empty($oldestIds)) {
                        $deletedCount += AuditLog::deleteAll(['in', 'id', $oldestIds]);
                    }
                }
            }
        }

        return $deletedCount;
    }

    /**
     * Get available actions for filtering
     * @return array
     */
    public function getAvailableActions()
    {
        $tenantId = $this->getCurrentTenantId();
        $query = AuditLog::find()->select('action')->distinct();
        
        if ($tenantId !== null) {
            $query->where(['tenant_id' => $tenantId]);
        }
        
        return $query->column();
    }

    /**
     * Get available model classes for filtering
     * @return array
     */
    public function getAvailableModelClasses()
    {
        $tenantId = $this->getCurrentTenantId();
        $query = AuditLog::find()
            ->select('model_class')
            ->distinct()
            ->where(['not', ['model_class' => null]]);
        
        if ($tenantId !== null) {
            $query->andWhere(['tenant_id' => $tenantId]);
        }
        
        return $query->column();
    }

    /**
     * Get current tenant ID
     * @return int|null
     */
    protected function getCurrentTenantId()
    {
        if (Yii::$app->has('tenantManager')) {
            return Yii::$app->tenantManager->getCurrentTenantId();
        }

        if (!Yii::$app->user->isGuest && property_exists(Yii::$app->user->identity, 'tenant_id')) {
            return Yii::$app->user->identity->tenant_id;
        }

        return null;
    }

    /**
     * Log bulk operation
     * @param string $action
     * @param array $items Array of items affected
     * @param string $description
     * @return bool
     */
    public function logBulkOperation($action, $items, $description)
    {
        $data = [
            'bulk_operation' => true,
            'items_count' => count($items),
            'items' => $items,
        ];

        return $this->log($action, $description, $data);
    }

    /**
     * Get audit trail for a specific model
     * @param string $modelClass
     * @param int $modelId
     * @return ActiveDataProvider
     */
    public function getModelAuditTrail($modelClass, $modelId)
    {
        $query = AuditLog::find()
            ->where([
                'model_class' => $modelClass,
                'model_id' => $modelId,
            ]);

        // Apply tenant filtering
        $tenantId = $this->getCurrentTenantId();
        if ($tenantId !== null) {
            $query->andWhere(['tenant_id' => $tenantId]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
            ],
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);
    }

    /**
     * Get audit statistics for monitoring
     * @param int|null $tenantId
     * @param int $days
     * @return array
     */
    public function getAuditStats($tenantId = null, $days = 7)
    {
        $query = AuditLog::find();
        
        if ($tenantId) {
            $query->andWhere(['tenant_id' => $tenantId]);
        }
        
        $since = time() - ($days * 24 * 3600);
        $query->andWhere(['>=', 'created_at', $since]);
        
        $stats = [
            'total_events' => $query->count(),
            'events_by_action' => [],
            'events_by_day' => [],
            'top_users' => [],
            'suspicious_activity' => [],
        ];
        
        // Events by action
        $actionStats = $query->select(['action', 'COUNT(*) as count'])
            ->groupBy('action')
            ->orderBy('count DESC')
            ->asArray()
            ->all();
        
        foreach ($actionStats as $stat) {
            $stats['events_by_action'][$stat['action']] = (int) $stat['count'];
        }
        
        // Events by day
        for ($i = $days - 1; $i >= 0; $i--) {
            $dayStart = strtotime(date('Y-m-d', time() - ($i * 24 * 3600)));
            $dayEnd = $dayStart + 24 * 3600 - 1;
            
            $dayCount = (clone $query)->andWhere(['between', 'created_at', $dayStart, $dayEnd])->count();
            $stats['events_by_day'][date('Y-m-d', $dayStart)] = (int) $dayCount;
        }
        
        // Top users by activity
        $userStats = $query->select(['user_id', 'COUNT(*) as count'])
            ->andWhere(['IS NOT', 'user_id', null])
            ->groupBy('user_id')
            ->orderBy('count DESC')
            ->limit(10)
            ->asArray()
            ->all();
        
        foreach ($userStats as $stat) {
            $stats['top_users'][] = [
                'user_id' => (int) $stat['user_id'],
                'event_count' => (int) $stat['count'],
            ];
        }
        
        // Detect suspicious activity (multiple failed logins, etc.)
        $suspiciousQuery = (clone $query)->andWhere(['action' => 'login_failed']);
        $failedLogins = $suspiciousQuery->select(['ip_address', 'COUNT(*) as count'])
            ->groupBy('ip_address')
            ->having('count > 5')
            ->orderBy('count DESC')
            ->asArray()
            ->all();
        
        foreach ($failedLogins as $login) {
            $stats['suspicious_activity'][] = [
                'type' => 'multiple_failed_logins',
                'ip_address' => $login['ip_address'],
                'count' => (int) $login['count'],
            ];
        }
        
        return $stats;
    }
    
    /**
     * Enhanced log method with monitoring integration
     * @param string $action
     * @param string|null $description
     * @param array $data
     * @param string|null $modelClass
     * @param int|null $modelId
     * @return bool
     */
    public function logWithMonitoring($action, $description = null, $data = [], $modelClass = null, $modelId = null)
    {
        $result = $this->log($action, $description, $data, $modelClass, $modelId);
        
        if ($result) {
            // Log to application log as well for monitoring
            Yii::info([
                'event' => 'audit_log',
                'action' => $action,
                'model_class' => $modelClass,
                'model_id' => $modelId,
                'user_id' => Yii::$app->user->isGuest ? null : Yii::$app->user->id,
                'tenant_id' => $this->getCurrentTenantId(),
                'ip_address' => Yii::$app instanceof \yii\web\Application ? Yii::$app->request->getUserIP() : null,
                'timestamp' => time(),
            ], 'audit');
            
            // Check for suspicious patterns
            $this->checkSuspiciousActivity($action, $data);
        }
        
        return $result;
    }
    
    /**
     * Check for suspicious activity patterns
     * @param string $action
     * @param array $data
     */
    protected function checkSuspiciousActivity($action, $data)
    {
        $ip = Yii::$app instanceof \yii\web\Application ? Yii::$app->request->getUserIP() : null;
        
        if (!$ip) {
            return;
        }
        
        // Check for multiple failed login attempts
        if ($action === 'login' && isset($data['success']) && !$data['success']) {
            $recentFailures = AuditLog::find()
                ->where(['action' => 'login', 'ip_address' => $ip])
                ->andWhere(['>=', 'created_at', time() - 300]) // Last 5 minutes
                ->count();
            
            if ($recentFailures >= 5) {
                Yii::warning([
                    'event' => 'suspicious_activity',
                    'type' => 'multiple_failed_logins',
                    'ip_address' => $ip,
                    'failure_count' => $recentFailures,
                    'timestamp' => time(),
                ], 'security');
            }
        }
        
        // Check for rapid successive actions
        if (in_array($action, ['create', 'update', 'delete'])) {
            $recentActions = AuditLog::find()
                ->where(['action' => $action, 'ip_address' => $ip])
                ->andWhere(['>=', 'created_at', time() - 60]) // Last minute
                ->count();
            
            if ($recentActions >= 20) {
                Yii::warning([
                    'event' => 'suspicious_activity',
                    'type' => 'rapid_actions',
                    'action' => $action,
                    'ip_address' => $ip,
                    'action_count' => $recentActions,
                    'timestamp' => time(),
                ], 'security');
            }
        }
    }
}