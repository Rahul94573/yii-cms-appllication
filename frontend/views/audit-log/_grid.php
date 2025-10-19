<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\AuditLogSearch $searchModel */

use yii\helpers\Html;
use yii\grid\GridView;

?>

<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'id' => 'audit-log-grid',
    'tableOptions' => ['class' => 'table table-cms mb-0'],
    'headerRowOptions' => ['class' => 'table-light'],
    'rowOptions' => function ($model) {
        $class = 'searchable-item';
        // Add row coloring based on action type
        if (strpos($model->action, 'error') !== false || strpos($model->action, 'fail') !== false) {
            $class .= ' table-danger';
        } elseif (strpos($model->action, 'login') !== false) {
            $class .= ' table-success';
        } elseif (strpos($model->action, 'delete') !== false) {
            $class .= ' table-warning';
        }
        return ['class' => $class];
    },
    'columns' => [
        [
            'attribute' => 'created_at',
            'format' => 'raw',
            'value' => function ($model) {
                return '<div class="text-nowrap">' . 
                       '<div class="small fw-bold">' . date('M j, Y', $model->created_at) . '</div>' .
                       '<small class="text-muted">' . date('H:i:s', $model->created_at) . '</small>' .
                       '</div>';
            },
            'headerOptions' => ['style' => 'width: 120px'],
        ],
        [
            'attribute' => 'user_id',
            'format' => 'raw',
            'value' => function ($model) {
                if ($model->user) {
                    return '<div class="d-flex align-items-center">' .
                           '<div class="avatar-circle me-2" style="width: 30px; height: 30px; font-size: 12px;">' .
                           '<i class="fas fa-user"></i>' .
                           '</div>' .
                           '<div>' .
                           '<div class="fw-bold small">' . Html::encode($model->user->username) . '</div>' .
                           '<small class="text-muted">' . Html::encode($model->user->role) . '</small>' .
                           '</div>' .
                           '</div>';
                }
                return '<span class="text-muted">System</span>';
            },
            'label' => 'User',
            'headerOptions' => ['style' => 'width: 150px'],
        ],
        [
            'attribute' => 'action',
            'format' => 'raw',
            'value' => function ($model) {
                $actionColors = [
                    'login' => 'success',
                    'logout' => 'info',
                    'create' => 'primary',
                    'update' => 'warning',
                    'delete' => 'danger',
                    'view' => 'secondary',
                    'upload' => 'info',
                    'download' => 'success',
                    'error' => 'danger',
                    'fail' => 'danger',
                ];
                
                $color = 'secondary';
                foreach ($actionColors as $key => $actionColor) {
                    if (strpos(strtolower($model->action), $key) !== false) {
                        $color = $actionColor;
                        break;
                    }
                }
                
                $icon = $this->render('_action_icon', ['action' => $model->action]);
                
                return '<span class="badge bg-' . $color . '">' . 
                       $icon . ' ' . Html::encode($model->action) . 
                       '</span>';
            },
            'filter' => Html::activeDropDownList(
                $searchModel,
                'action',
                [
                    'login' => 'Login',
                    'logout' => 'Logout',
                    'create' => 'Create',
                    'update' => 'Update',
                    'delete' => 'Delete',
                    'upload' => 'Upload',
                    'download' => 'Download',
                ],
                ['class' => 'form-select', 'prompt' => 'All Actions']
            ),
            'headerOptions' => ['style' => 'width: 120px'],
        ],
        [
            'attribute' => 'model_class',
            'format' => 'raw',
            'value' => function ($model) {
                if ($model->model_class) {
                    $className = basename(str_replace('\\', '/', $model->model_class));
                    $icon = '';
                    switch (strtolower($className)) {
                        case 'user':
                            $icon = '<i class="fas fa-user text-primary me-1"></i>';
                            break;
                        case 'content':
                            $icon = '<i class="fas fa-file-alt text-success me-1"></i>';
                            break;
                        case 'file':
                            $icon = '<i class="fas fa-folder text-info me-1"></i>';
                            break;
                        default:
                            $icon = '<i class="fas fa-cube text-secondary me-1"></i>';
                    }
                    return $icon . Html::encode($className);
                }
                return '<span class="text-muted">-</span>';
            },
            'label' => 'Resource',
            'headerOptions' => ['style' => 'width: 120px'],
        ],
        [
            'attribute' => 'model_id',
            'format' => 'raw',
            'value' => function ($model) {
                if ($model->model_id) {
                    return '<span class="badge bg-light text-dark">#' . $model->model_id . '</span>';
                }
                return '<span class="text-muted">-</span>';
            },
            'label' => 'ID',
            'headerOptions' => ['style' => 'width: 80px'],
        ],
        [
            'attribute' => 'ip_address',
            'format' => 'raw',
            'value' => function ($model) {
                if ($model->ip_address) {
                    return '<code class="small">' . Html::encode($model->ip_address) . '</code>';
                }
                return '<span class="text-muted">-</span>';
            },
            'headerOptions' => ['style' => 'width: 120px'],
        ],
        [
            'format' => 'raw',
            'value' => function ($model) {
                return Html::button('<i class="fas fa-eye"></i>', [
                    'class' => 'btn btn-sm btn-outline-info view-details',
                    'title' => 'View Details',
                    'data-bs-toggle' => 'tooltip',
                    'data-log-id' => $model->id,
                    'data-log-data' => json_encode([
                        'id' => $model->id,
                        'action' => $model->action,
                        'model_class' => $model->model_class,
                        'model_id' => $model->model_id,
                        'changes' => $model->getChangesArray(),
                        'ip_address' => $model->ip_address,
                        'user_agent' => $model->user_agent,
                        'created_at' => date('F j, Y \a\t g:i:s A', $model->created_at),
                        'user' => $model->user ? $model->user->username : 'System',
                    ]),
                ]);
            },
            'label' => 'Actions',
            'headerOptions' => ['style' => 'width: 80px'],
            'contentOptions' => ['class' => 'text-center'],
        ],
    ],
]); ?>