<?php

/** @var yii\web\View $this */
/** @var common\models\AuditLog $model */

use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Audit Log #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Audit Logs', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="audit-log-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-info-circle me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Detailed audit log information</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-2"></i>Back to List', ['index'], [
                'class' => 'btn btn-outline-secondary'
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info me-2"></i>
                        Log Details
                    </h6>
                </div>
                <div class="card-body">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-cms'],
                        'attributes' => [
                            'id',
                            [
                                'attribute' => 'created_at',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    return '<div>' . 
                                           '<div class="fw-bold">' . date('F j, Y', $model->created_at) . '</div>' .
                                           '<small class="text-muted">' . date('g:i:s A', $model->created_at) . '</small>' .
                                           '</div>';
                                },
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
                                               '<div class="fw-bold">' . Html::encode($model->user->username) . '</div>' .
                                               '<small class="text-muted">' . Html::encode($model->user->role) . '</small>' .
                                               '</div>' .
                                               '</div>';
                                    }
                                    return '<span class="text-muted">System</span>';
                                },
                                'label' => 'User',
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
                                    
                                    return '<span class="badge bg-' . $color . ' fs-6">' . 
                                           $icon . ' ' . Html::encode($model->getActionName()) . 
                                           '</span>';
                                },
                            ],
                            [
                                'attribute' => 'model_class',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    if ($model->model_class) {
                                        $className = $model->getModelName();
                                        $icon = '';
                                        switch (strtolower($className)) {
                                            case 'user':
                                                $icon = '<i class="fas fa-user text-primary me-2"></i>';
                                                break;
                                            case 'content':
                                                $icon = '<i class="fas fa-file-alt text-success me-2"></i>';
                                                break;
                                            case 'file':
                                                $icon = '<i class="fas fa-folder text-info me-2"></i>';
                                                break;
                                            default:
                                                $icon = '<i class="fas fa-cube text-secondary me-2"></i>';
                                        }
                                        return $icon . Html::encode($className);
                                    }
                                    return '<span class="text-muted">-</span>';
                                },
                                'label' => 'Resource Type',
                            ],
                            [
                                'attribute' => 'model_id',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    if ($model->model_id) {
                                        return '<span class="badge bg-light text-dark fs-6">#' . $model->model_id . '</span>';
                                    }
                                    return '<span class="text-muted">-</span>';
                                },
                                'label' => 'Resource ID',
                            ],
                            [
                                'attribute' => 'ip_address',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    if ($model->ip_address) {
                                        return '<code>' . Html::encode($model->ip_address) . '</code>';
                                    }
                                    return '<span class="text-muted">-</span>';
                                },
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <?php if (!empty($model->changes)): ?>
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Changes Made
                    </h6>
                </div>
                <div class="card-body">
                    <pre class="bg-light p-3 rounded small"><?= Html::encode(json_encode($model->getChangesArray(), JSON_PRETTY_PRINT)) ?></pre>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($model->user_agent)): ?>
            <div class="card cms-card mt-3">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-desktop me-2"></i>
                        User Agent
                    </h6>
                </div>
                <div class="card-body">
                    <p class="small mb-0"><?= Html::encode($model->user_agent) ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(45deg, #007bff, #6610f2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 16px;
}
</style>