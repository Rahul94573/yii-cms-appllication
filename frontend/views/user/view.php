<?php

/** @var yii\web\View $this */
/** @var common\models\User $model */

use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->username;
$this->params['breadcrumbs'][] = ['label' => 'Users', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-user me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">User profile and information</p>
        </div>
        <div class="btn-group">
            <?= Html::a('<i class="fas fa-edit me-2"></i>Edit', ['update', 'id' => $model->id], [
                'class' => 'btn btn-cms-primary',
                'encode' => false
            ]) ?>
            <?= Html::a('<i class="fas fa-trash me-2"></i>Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger btn-delete',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this user?',
                    'method' => 'post',
                ],
                'encode' => false
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        User Information
                    </h6>
                </div>
                <div class="card-body">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-striped table-bordered detail-view'],
                        'attributes' => [
                            [
                                'attribute' => 'id',
                                'format' => 'raw',
                                'value' => '<span class="badge bg-secondary">#' . $model->id . '</span>',
                            ],
                            [
                                'attribute' => 'username',
                                'format' => 'raw',
                                'value' => '<strong>' . Html::encode($model->username) . '</strong>',
                            ],
                            [
                                'attribute' => 'email',
                                'format' => 'raw',
                                'value' => '<a href="mailto:' . Html::encode($model->email) . '" class="text-decoration-none">' . 
                                          '<i class="fas fa-envelope me-1"></i>' . Html::encode($model->email) . '</a>',
                            ],
                            [
                                'attribute' => 'role',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    $roleColors = [
                                        'admin' => 'danger',
                                        'editor' => 'warning',
                                        'viewer' => 'info',
                                    ];
                                    $color = $roleColors[$model->role] ?? 'secondary';
                                    return '<span class="badge bg-' . $color . ' fs-6">' . 
                                           '<i class="fas fa-user-tag me-1"></i>' . 
                                           Html::encode(ucfirst($model->role)) . 
                                           '</span>';
                                },
                            ],
                            [
                                'attribute' => 'status',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    if ($model->status == \common\models\User::STATUS_ACTIVE) {
                                        return '<span class="badge bg-success fs-6"><i class="fas fa-check me-1"></i>Active</span>';
                                    } else {
                                        return '<span class="badge bg-secondary fs-6"><i class="fas fa-ban me-1"></i>Inactive</span>';
                                    }
                                },
                            ],
                            [
                                'attribute' => 'created_at',
                                'format' => 'raw',
                                'value' => '<i class="fas fa-calendar me-1"></i>' . date('F j, Y \a\t g:i A', $model->created_at),
                            ],
                            [
                                'attribute' => 'updated_at',
                                'format' => 'raw',
                                'value' => '<i class="fas fa-clock me-1"></i>' . date('F j, Y \a\t g:i A', $model->updated_at),
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        User Statistics
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="cms-stats-number text-primary">0</div>
                            <small class="text-muted">Content Created</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="cms-stats-number text-success">0</div>
                            <small class="text-muted">Files Uploaded</small>
                        </div>
                        <div class="col-6">
                            <div class="cms-stats-number text-info">0</div>
                            <small class="text-muted">Login Count</small>
                        </div>
                        <div class="col-6">
                            <div class="cms-stats-number text-warning">
                                <?= $model->created_at ? ceil((time() - $model->created_at) / (60 * 60 * 24)) : 0 ?>
                            </div>
                            <small class="text-muted">Days Active</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-shield-alt me-2"></i>
                        Permissions
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    $permissions = [];
                    switch ($model->role) {
                        case 'admin':
                            $permissions = [
                                'Manage Users' => 'fas fa-users text-danger',
                                'Manage Content' => 'fas fa-file-alt text-primary',
                                'Manage Files' => 'fas fa-folder text-success',
                                'View Audit Logs' => 'fas fa-history text-info',
                            ];
                            break;
                        case 'editor':
                            $permissions = [
                                'Manage Content' => 'fas fa-file-alt text-primary',
                                'Manage Files' => 'fas fa-folder text-success',
                            ];
                            break;
                        case 'viewer':
                            $permissions = [
                                'View Content' => 'fas fa-eye text-muted',
                            ];
                            break;
                    }
                    ?>
                    
                    <?php if (!empty($permissions)): ?>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($permissions as $permission => $icon): ?>
                                <li class="mb-2">
                                    <i class="<?= $icon ?> me-2"></i>
                                    <?= $permission ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted mb-0">No specific permissions assigned.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.cms-stats-number {
    font-size: 1.5rem;
    font-weight: bold;
}

.detail-view th {
    background-color: #f8f9fa;
    font-weight: 600;
    width: 30%;
}

.detail-view td {
    vertical-align: middle;
}
</style>