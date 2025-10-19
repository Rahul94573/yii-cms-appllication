<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\ContentSearch $searchModel */

use common\models\Content;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

$this->title = 'Content Management';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="content-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-file-alt me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Create and manage your content</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-plus me-2"></i>New Content', ['create'], [
                'class' => 'btn btn-cms-primary',
                'encode' => false
            ]) ?>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-primary">0</div>
                            <div class="text-muted">Total Content</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-file-alt fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-success">0</div>
                            <div class="text-muted">Published</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-globe fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-warning">0</div>
                            <div class="text-muted">Drafts</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-edit fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-secondary">0</div>
                            <div class="text-muted">Archived</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-archive fa-2x text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card cms-card">
        <div class="card-header bg-light">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>
                        Content List
                    </h6>
                </div>
                <div class="col-md-6 text-end">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-outline-success bulk-action-btn" 
                                data-action="publish" data-target-table="#content-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-globe me-1"></i>Publish
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning bulk-action-btn" 
                                data-action="draft" data-target-table="#content-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-edit me-1"></i>Draft
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary bulk-action-btn" 
                                data-action="archive" data-target-table="#content-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-archive me-1"></i>Archive
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger bulk-action-btn" 
                                data-action="delete" data-target-table="#content-grid" data-action-url="<?= Url::to(['bulk-action']) ?>">
                            <i class="fas fa-trash me-1"></i>Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <?php Pjax::begin(['id' => 'content-pjax']); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'id' => 'content-grid',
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
                        'attribute' => 'title',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $content = '<div class="d-flex align-items-start">';
                            $content .= '<div class="content-icon me-3 mt-1">';
                            $content .= '<i class="fas fa-file-alt text-primary"></i>';
                            $content .= '</div>';
                            $content .= '<div class="flex-grow-1">';
                            $content .= '<div class="fw-bold mb-1">' . Html::encode($model->title) . '</div>';
                            if ($model->excerpt) {
                                $content .= '<div class="text-muted small">' . Html::encode(substr($model->excerpt, 0, 100)) . '...</div>';
                            }
                            $content .= '<div class="small text-muted mt-1">';
                            $content .= '<i class="fas fa-link me-1"></i>' . Html::encode($model->slug);
                            $content .= '</div>';
                            $content .= '</div>';
                            $content .= '</div>';
                            return $content;
                        },
                        'headerOptions' => ['style' => 'width: 40%'],
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $statusConfig = [
                                'published' => ['class' => 'success', 'icon' => 'globe'],
                                'draft' => ['class' => 'warning', 'icon' => 'edit'],
                                'archived' => ['class' => 'secondary', 'icon' => 'archive'],
                            ];
                            $config = $statusConfig[$model->status] ?? ['class' => 'secondary', 'icon' => 'question'];
                            return '<span class="badge bg-' . $config['class'] . '">' . 
                                   '<i class="fas fa-' . $config['icon'] . ' me-1"></i>' . 
                                   Html::encode(ucfirst($model->status)) . 
                                   '</span>';
                        },
                        'filter' => Html::activeDropDownList(
                            $searchModel,
                            'status',
                            ['published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'],
                            ['class' => 'form-select', 'prompt' => 'All Status']
                        ),
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'author_id',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->author) {
                                return '<div class="d-flex align-items-center">' .
                                       '<div class="avatar-circle me-2" style="width: 30px; height: 30px; font-size: 12px;">' .
                                       '<i class="fas fa-user"></i>' .
                                       '</div>' .
                                       '<div>' .
                                       '<div class="fw-bold small">' . Html::encode($model->author->username) . '</div>' .
                                       '</div>' .
                                       '</div>';
                            }
                            return '<span class="text-muted">Unknown</span>';
                        },
                        'label' => 'Author',
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'attribute' => 'created_at',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return '<div class="text-nowrap">' . 
                                   '<div class="small">' . date('M j, Y', $model->created_at) . '</div>' .
                                   '<small class="text-muted">' . date('g:i A', $model->created_at) . '</small>' .
                                   '</div>';
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'updated_at',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return '<div class="text-nowrap">' . 
                                   '<div class="small">' . date('M j, Y', $model->updated_at) . '</div>' .
                                   '<small class="text-muted">' . date('g:i A', $model->updated_at) . '</small>' .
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
                                    'data-confirm' => 'Are you sure you want to delete this content?',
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
.content-icon {
    width: 30px;
    text-align: center;
}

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