<?php

namespace backend\controllers\api;

use Yii;
use yii\rest\ActiveController;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\Cors;
use yii\data\ActiveDataProvider;
use common\models\AuditLog;
use common\components\JwtAuth;

/**
 * Audit Log API Controller
 * 
 * Handles audit log retrieval and filtering with tenant isolation,
 * search functionality, and comprehensive activity tracking.
 */
class AuditLogController extends ActiveController
{
    public $modelClass = 'common\models\AuditLog';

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
        ];
    }

    /**
     * List audit logs within current tenant with filtering
     * 
     * @return ActiveDataProvider
     * @throws ForbiddenHttpException
     */
    public function actionIndex()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can view audit logs (typically admin only)
        if (!$currentUser->isAdmin()) {
            throw new ForbiddenHttpException('You do not have permission to view audit logs');
        }

        $request = Yii::$app->request;
        
        $query = AuditLog::find()
            ->where(['tenant_id' => $currentUser->tenant_id])
            ->with(['user', 'tenant']);

        // Filter by action type
        $action = $request->get('action');
        if ($action) {
            $query->andWhere(['action' => $action]);
        }

        // Filter by user ID
        $userId = $request->get('user_id');
        if ($userId) {
            $query->andWhere(['user_id' => $userId]);
        }

        // Filter by model class
        $modelClass = $request->get('model_class');
        if ($modelClass) {
            $query->andWhere(['model_class' => $modelClass]);
        }

        // Filter by model ID
        $modelId = $request->get('model_id');
        if ($modelId) {
            $query->andWhere(['model_id' => $modelId]);
        }

        // Filter by date range
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        
        if ($dateFrom) {
            $fromTimestamp = strtotime($dateFrom);
            if ($fromTimestamp !== false) {
                $query->andWhere(['>=', 'created_at', $fromTimestamp]);
            }
        }
        
        if ($dateTo) {
            $toTimestamp = strtotime($dateTo . ' 23:59:59');
            if ($toTimestamp !== false) {
                $query->andWhere(['<=', 'created_at', $toTimestamp]);
            }
        }

        // Filter by IP address
        $ipAddress = $request->get('ip_address');
        if ($ipAddress) {
            $query->andWhere(['ip_address' => $ipAddress]);
        }

        // Search in changes JSON field
        $search = $request->get('search');
        if ($search) {
            $query->andWhere(['like', 'changes', $search]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $request->get('per-page', 50),
            ],
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
                'attributes' => [
                    'id',
                    'action',
                    'model_class',
                    'model_id',
                    'user_id',
                    'ip_address',
                    'created_at',
                ],
            ],
        ]);
    }

    /**
     * Get audit log statistics
     * 
     * @return array Statistics data
     * @throws ForbiddenHttpException
     */
    public function actionStats()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can view audit logs
        if (!$currentUser->isAdmin()) {
            throw new ForbiddenHttpException('You do not have permission to view audit log statistics');
        }

        $request = Yii::$app->request;
        $tenantId = $currentUser->tenant_id;

        // Date range for statistics (default to last 30 days)
        $dateFrom = $request->get('date_from', date('Y-m-d', strtotime('-30 days')));
        $dateTo = $request->get('date_to', date('Y-m-d'));
        
        $fromTimestamp = strtotime($dateFrom);
        $toTimestamp = strtotime($dateTo . ' 23:59:59');

        // Base query for the date range
        $baseQuery = AuditLog::find()
            ->where(['tenant_id' => $tenantId])
            ->andWhere(['>=', 'created_at', $fromTimestamp])
            ->andWhere(['<=', 'created_at', $toTimestamp]);

        // Total logs count
        $totalLogs = (clone $baseQuery)->count();

        // Logs by action
        $logsByAction = (clone $baseQuery)
            ->select(['action', 'COUNT(*) as count'])
            ->groupBy('action')
            ->orderBy(['count' => SORT_DESC])
            ->asArray()
            ->all();

        // Logs by user
        $logsByUser = (clone $baseQuery)
            ->select(['user_id', 'COUNT(*) as count'])
            ->where(['!=', 'user_id', null])
            ->groupBy('user_id')
            ->orderBy(['count' => SORT_DESC])
            ->limit(10)
            ->with('user')
            ->asArray()
            ->all();

        // Logs by model class
        $logsByModel = (clone $baseQuery)
            ->select(['model_class', 'COUNT(*) as count'])
            ->where(['!=', 'model_class', null])
            ->groupBy('model_class')
            ->orderBy(['count' => SORT_DESC])
            ->asArray()
            ->all();

        // Daily activity (last 7 days)
        $dailyActivity = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $dayStart = strtotime($date);
            $dayEnd = strtotime($date . ' 23:59:59');
            
            $count = (clone $baseQuery)
                ->andWhere(['>=', 'created_at', $dayStart])
                ->andWhere(['<=', 'created_at', $dayEnd])
                ->count();
                
            $dailyActivity[] = [
                'date' => $date,
                'count' => (int)$count,
            ];
        }

        // Recent critical actions (admin-level actions)
        $criticalActions = ['user_created', 'user_deleted', 'role_changed', 'tenant_modified'];
        $recentCritical = (clone $baseQuery)
            ->andWhere(['in', 'action', $criticalActions])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(10)
            ->with(['user'])
            ->all();

        return [
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $dateFrom,
                    'to' => $dateTo,
                ],
                'summary' => [
                    'total_logs' => (int)$totalLogs,
                    'unique_users' => (clone $baseQuery)->select('user_id')->distinct()->count(),
                    'unique_actions' => (clone $baseQuery)->select('action')->distinct()->count(),
                ],
                'logs_by_action' => array_map(function($item) {
                    return [
                        'action' => $item['action'],
                        'count' => (int)$item['count'],
                    ];
                }, $logsByAction),
                'logs_by_user' => array_map(function($item) {
                    return [
                        'user_id' => (int)$item['user_id'],
                        'count' => (int)$item['count'],
                        'username' => $item['user']['username'] ?? 'Unknown',
                    ];
                }, $logsByUser),
                'logs_by_model' => array_map(function($item) {
                    return [
                        'model_class' => $item['model_class'],
                        'count' => (int)$item['count'],
                    ];
                }, $logsByModel),
                'daily_activity' => $dailyActivity,
                'recent_critical' => array_map(function($log) {
                    return [
                        'id' => $log->id,
                        'action' => $log->action,
                        'model_class' => $log->model_class,
                        'model_id' => $log->model_id,
                        'user' => $log->user ? [
                            'id' => $log->user->id,
                            'username' => $log->user->username,
                        ] : null,
                        'ip_address' => $log->ip_address,
                        'created_at' => $log->created_at,
                        'changes' => $log->changes ? json_decode($log->changes, true) : null,
                    ];
                }, $recentCritical),
            ]
        ];
    }

    /**
     * Export audit logs to CSV
     * 
     * @return Response CSV file response
     * @throws ForbiddenHttpException
     */
    public function actionExport()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can view audit logs
        if (!$currentUser->isAdmin()) {
            throw new ForbiddenHttpException('You do not have permission to export audit logs');
        }

        $request = Yii::$app->request;
        
        $query = AuditLog::find()
            ->where(['tenant_id' => $currentUser->tenant_id])
            ->with(['user']);

        // Apply same filters as index action
        $action = $request->get('action');
        if ($action) {
            $query->andWhere(['action' => $action]);
        }

        $userId = $request->get('user_id');
        if ($userId) {
            $query->andWhere(['user_id' => $userId]);
        }

        $modelClass = $request->get('model_class');
        if ($modelClass) {
            $query->andWhere(['model_class' => $modelClass]);
        }

        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        
        if ($dateFrom) {
            $fromTimestamp = strtotime($dateFrom);
            if ($fromTimestamp !== false) {
                $query->andWhere(['>=', 'created_at', $fromTimestamp]);
            }
        }
        
        if ($dateTo) {
            $toTimestamp = strtotime($dateTo . ' 23:59:59');
            if ($toTimestamp !== false) {
                $query->andWhere(['<=', 'created_at', $toTimestamp]);
            }
        }

        // Limit export to prevent memory issues
        $query->limit(10000);
        $query->orderBy(['created_at' => SORT_DESC]);

        $logs = $query->all();

        // Generate CSV content
        $csvContent = "ID,Action,Model Class,Model ID,User,IP Address,User Agent,Created At,Changes\n";
        
        foreach ($logs as $log) {
            $csvContent .= sprintf(
                "%d,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $log->id,
                $this->escapeCsv($log->action),
                $this->escapeCsv($log->model_class),
                $log->model_id ?: '',
                $this->escapeCsv($log->user ? $log->user->username : ''),
                $this->escapeCsv($log->ip_address),
                $this->escapeCsv($log->user_agent),
                date('Y-m-d H:i:s', $log->created_at),
                $this->escapeCsv($log->changes)
            );
        }

        // Set response headers for CSV download
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="audit_logs_' . date('Y-m-d_H-i-s') . '.csv"');
        $response->content = $csvContent;

        return $response;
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
     * Escape CSV field value
     * 
     * @param string $value Field value
     * @return string Escaped value
     */
    protected function escapeCsv($value)
    {
        if ($value === null) {
            return '';
        }
        
        $value = (string)$value;
        
        // Escape quotes and wrap in quotes if necessary
        if (strpos($value, '"') !== false || strpos($value, ',') !== false || strpos($value, "\n") !== false) {
            $value = '"' . str_replace('"', '""', $value) . '"';
        }
        
        return $value;
    }
}