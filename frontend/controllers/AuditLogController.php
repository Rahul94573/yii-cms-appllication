<?php

namespace frontend\controllers;

use Yii;
use common\models\AuditLog;
use common\models\AuditLogSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;
use yii\helpers\Json;
use yii\helpers\ArrayHelper;

/**
 * AuditLogController implements the CRUD actions for AuditLog model.
 */
class AuditLogController extends Controller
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
                        'matchCallback' => function ($rule, $action) {
                            // Only allow admin and editor roles to view audit logs
                            if (Yii::$app->user->isGuest) {
                                return false;
                            }
                            return in_array(Yii::$app->user->identity->role, ['admin', 'editor']);
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'export' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all AuditLog models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new AuditLogSearch();
        $dataProvider = $searchModel->searchWithProvider(Yii::$app->request->queryParams);

        // Get statistics for the dashboard
        $statistics = $searchModel->getStatistics();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'statistics' => $statistics,
        ]);
    }

    /**
     * Displays a single AuditLog model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'success' => true,
                'data' => [
                    'id' => $model->id,
                    'action' => $model->getActionName(),
                    'model_class' => $model->getModelName(),
                    'model_id' => $model->model_id,
                    'changes' => $model->getChangesArray(),
                    'ip_address' => $model->ip_address,
                    'user_agent' => $model->user_agent,
                    'created_at' => date('F j, Y \a\t g:i:s A', $model->created_at),
                    'user' => $model->user ? $model->user->username : 'System',
                    'user_role' => $model->user ? $model->user->role : null,
                ],
            ];
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Export audit logs to CSV
     * @return mixed
     */
    public function actionExport()
    {
        $searchModel = new AuditLogSearch();
        
        // Get all parameters for export (remove pagination)
        $params = Yii::$app->request->post();
        $dataProvider = $searchModel->searchWithProvider($params);
        $dataProvider->pagination = false; // Get all records
        
        $models = $dataProvider->getModels();
        
        // Set response headers for CSV download
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->headers->add('Content-Type', 'text/csv; charset=utf-8');
        Yii::$app->response->headers->add('Content-Disposition', 'attachment; filename="audit_logs_' . date('Y-m-d_H-i-s') . '.csv"');
        
        // Create CSV content
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // CSV headers
        fputcsv($output, [
            'ID',
            'Date & Time',
            'User',
            'Role',
            'Action',
            'Resource',
            'Resource ID',
            'IP Address',
            'User Agent',
            'Changes'
        ]);
        
        // CSV data
        foreach ($models as $model) {
            $changes = '';
            if (!empty($model->changes)) {
                $changesArray = $model->getChangesArray();
                $changes = Json::encode($changesArray);
            }
            
            fputcsv($output, [
                $model->id,
                date('Y-m-d H:i:s', $model->created_at),
                $model->user ? $model->user->username : 'System',
                $model->user ? $model->user->role : '',
                $model->getActionName(),
                $model->getModelName(),
                $model->model_id,
                $model->ip_address,
                $model->user_agent,
                $changes,
            ]);
        }
        
        fclose($output);
        return Yii::$app->response;
    }

    /**
     * Get users list for AJAX requests
     * @return array
     */
    public function actionGetUsers()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $searchModel = new AuditLogSearch();
        $users = $searchModel->getUsersList();
        
        $result = [];
        foreach ($users as $id => $username) {
            $result[] = ['id' => $id, 'text' => $username];
        }
        
        return ['results' => $result];
    }

    /**
     * Get statistics for dashboard
     * @return array
     */
    public function actionGetStatistics()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $searchModel = new AuditLogSearch();
        $statistics = $searchModel->getStatistics();
        $actionDistribution = $searchModel->getActionDistribution();
        
        return [
            'statistics' => $statistics,
            'actionDistribution' => $actionDistribution,
        ];
    }

    /**
     * Filter audit logs by quick filters
     * @return mixed
     */
    public function actionFilter()
    {
        $searchModel = new AuditLogSearch();
        
        // Handle quick filters
        $quickFilter = Yii::$app->request->get('quick');
        if ($quickFilter) {
            $params = [];
            switch ($quickFilter) {
                case 'login':
                    $params['AuditLogSearch']['action'] = 'login';
                    break;
                case 'content':
                    $params['AuditLogSearch']['model_class'] = 'Content';
                    break;
                case 'file':
                    $params['AuditLogSearch']['model_class'] = 'File';
                    break;
                case 'user':
                    $params['AuditLogSearch']['model_class'] = 'User';
                    break;
                case 'error':
                    // This would need to be implemented based on how errors are logged
                    $params['AuditLogSearch']['action'] = 'error';
                    break;
            }
        } else {
            $params = Yii::$app->request->queryParams;
        }
        
        $dataProvider = $searchModel->searchWithProvider($params);
        
        if (Yii::$app->request->isAjax) {
            return $this->renderPartial('_grid', [
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
            ]);
        }
        
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Search audit logs
     * @return mixed
     */
    public function actionSearch()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $searchTerm = Yii::$app->request->get('q', '');
        $searchModel = new AuditLogSearch();
        
        // Create a custom search query
        $query = AuditLog::find()->with(['user']);
        
        // Apply tenant isolation
        if (!Yii::$app->user->isGuest && property_exists(Yii::$app->user->identity, 'tenant_id')) {
            $query->andWhere(['tenant_id' => Yii::$app->user->identity->tenant_id]);
        }
        
        if (!empty($searchTerm)) {
            $query->andWhere([
                'or',
                ['like', 'action', $searchTerm],
                ['like', 'model_class', $searchTerm],
                ['like', 'ip_address', $searchTerm],
                ['like', 'changes', $searchTerm],
            ]);
        }
        
        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            'pagination' => ['pageSize' => 20],
        ]);
        
        $models = $dataProvider->getModels();
        $results = [];
        
        foreach ($models as $model) {
            $results[] = [
                'id' => $model->id,
                'action' => $model->getActionName(),
                'model' => $model->getModelName(),
                'user' => $model->user ? $model->user->username : 'System',
                'date' => date('M j, Y H:i', $model->created_at),
                'ip' => $model->ip_address,
            ];
        }
        
        return [
            'success' => true,
            'results' => $results,
            'total' => $dataProvider->getTotalCount(),
        ];
    }

    /**
     * Finds the AuditLog model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return AuditLog the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        $query = AuditLog::find()->where(['id' => $id]);
        
        // Apply tenant isolation
        if (!Yii::$app->user->isGuest && property_exists(Yii::$app->user->identity, 'tenant_id')) {
            $query->andWhere(['tenant_id' => Yii::$app->user->identity->tenant_id]);
        }
        
        if (($model = $query->one()) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested audit log does not exist.');
    }
}