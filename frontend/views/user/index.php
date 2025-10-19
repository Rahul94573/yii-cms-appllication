<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\UserSearch $searchModel */

use common\models\User;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

$this->title = 'User Management';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-users me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Manage user accounts and permissions</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-user-plus me-2"></i>Add User', ['create'], [
                'class' => 'btn btn-cms-primary',
                'encode' => false
            ]) ?>
        </div>
    </div>

    <div class="card cms-card">
        <div class="card-header bg-light">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>
                        User List
                    </h6>
                </div>
                <div class="col-md-6 text-end">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-outline-secondary bulk-action-btn" 
                                data-action="activate" data-target-table="#user-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-check me-1"></i>Activate
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning bulk-action-btn" 
                                data-action="deactivate" data-target-table="#user-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-ban me-1"></i>Deactivate
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger bulk-action-btn" 
                                data-action="delete" data-target-table="#user-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-trash me-1"></i>Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <?php Pjax::begin(['id' => 'user-pjax']); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'id' => 'user-grid',
                'tableOptions' => ['class' => 'table table-cms mb-0'],
                'headerRowOptions' => ['class' => 'table-light'],
                'rowOptions' => function ($model, $key, $index, $grid) {
                    return ['class' => 'searchable-item'];
                },
                'columns' => [
                    [
                        'class' => 'yii\grid\CheckboxColumn',
                        'headerOptions' => ['style' => 'width: 50px'],
                        'checkboxOptions' => function ($model, $key, $index, $column) {
                            return ['value' => $model->id];
                        },
                        'header' => Html::checkBox('select-all', false, ['class' => 'select-all-checkbox']),
                    ],
                    [
                        'attribute' => 'username',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $avatar = '<div class="d-flex align-items-center">';
                            $avatar .= '<div class="avatar-circle me-3">';
                            $avatar .= '<i class="fas fa-user"></i>';
                            $avatar .= '</div>';
                            $avatar .= '<div>';
                            $avatar .= '<div class="fw-bold">' . Html::encode($model->username) . '</div>';
                            $avatar .= '<small class="text-muted">' . Html::encode($model->email) . '</small>';
                            $avatar .= '</div>';
                            $avatar .= '</div>';
                            return $avatar;
                        },
                        'headerOptions' => ['style' => 'width: 300px'],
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
                            return '<span class="badge bg-' . $color . '">' . 
                                   '<i class="fas fa-user-tag me-1"></i>' . 
                                   Html::encode(ucfirst($model->role)) . 
                                   '</span>';
                        },
                        'filter' => Html::activeDropDownList(
                            $searchModel,
                            'role',
                            ['admin' => 'Admin', 'editor' => 'Editor', 'viewer' => 'Viewer'],
                            ['class' => 'form-select', 'prompt' => 'All Roles']
                        ),
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->status == User::STATUS_ACTIVE) {
                                return '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Active</span>';
                            } else {
                                return '<span class="badge bg-secondary"><i class="fas fa-ban me-1"></i>Inactive</span>';
                            }
                        },
                        'filter' => Html::activeDropDownList(
                            $searchModel,
                            'status',
                            [User::STATUS_ACTIVE => 'Active', User::STATUS_INACTIVE => 'Inactive'],
                            ['class' => 'form-select', 'prompt' => 'All Status']
                        ),
                        'headerOptions' => ['style' => 'width: 100px'],
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return '<div class="text-nowrap">' . 
                                   '<div>' . date('M j, Y', $model->created_at) . '</div>' .
                                   '<small class="text-muted">' . date('g:i A', $model->created_at) . '</small>' .
                                   '</div>';
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'class' => ActionColumn::class,
                        'template' => '{view} {update} {delete}',
                        'buttons' => [
                            'view' => function ($url, $model, $key) {
                                return Html::a('<i class="fas fa-eye"></i>', $url, [
                                    'class' => 'btn btn-sm btn-outline-info me-1',
                                    'title' => 'View',
                                    'data-bs-toggle' => 'tooltip',
                                ]);
                            },
                            'update' => function ($url, $model, $key) {
                                return Html::a('<i class="fas fa-edit"></i>', $url, [
                                    'class' => 'btn btn-sm btn-outline-primary me-1',
                                    'title' => 'Edit',
                                    'data-bs-toggle' => 'tooltip',
                                ]);
                            },
                            'delete' => function ($url, $model, $key) {
                                return Html::a('<i class="fas fa-trash"></i>', $url, [
                                    'class' => 'btn btn-sm btn-outline-danger btn-delete',
                                    'title' => 'Delete',
                                    'data-bs-toggle' => 'tooltip',
                                    'data-method' => 'post',
                                    'data-confirm' => 'Are you sure you want to delete this user?',
                                ]);
                            },
                        ],
                        'headerOptions' => ['style' => 'width: 120px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                ],
            ]); ?>

            <?php Pjax::end(); ?>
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

.table-cms tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.table-cms tbody tr.table-active {
    background-color: rgba(0, 123, 255, 0.1);
}
</style>