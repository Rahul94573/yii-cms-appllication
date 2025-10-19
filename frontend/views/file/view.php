<?php

/** @var yii\web\View $this */
/** @var common\models\File $model */

use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = $model->original_name;
$this->params['breadcrumbs'][] = ['label' => 'Files', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="file-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-file me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">File details and preview</p>
        </div>
        <div class="btn-group">
            <?php if ($model->canEdit()): ?>
                <?= Html::a('<i class="fas fa-edit me-2"></i>Edit', ['update', 'id' => $model->id], [
                    'class' => 'btn btn-outline-primary'
                ]) ?>
            <?php endif; ?>
            <?= Html::a('<i class="fas fa-download me-2"></i>Download', ['download', 'id' => $model->id], [
                'class' => 'btn btn-success'
            ]) ?>
            <?php if ($model->canDelete()): ?>
                <?= Html::a('<i class="fas fa-trash me-2"></i>Delete', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-outline-danger',
                    'data' => [
                        'confirm' => 'Are you sure you want to delete this file?',
                        'method' => 'post',
                    ],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <!-- File Preview -->
            <div class="card cms-card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-eye me-2"></i>
                        Preview
                    </h6>
                </div>
                <div class="card-body text-center">
                    <?php if ($model->isImage()): ?>
                        <img src="<?= $model->getUrl() ?>" class="img-fluid rounded" alt="<?= Html::encode($model->original_name) ?>" style="max-height: 400px;">
                    <?php else: ?>
                        <div class="file-preview-placeholder py-5">
                            <div class="fa-4x mb-3">
                                <?= $this->render('_file_icon', ['model' => $model]) ?>
                            </div>
                            <h5><?= Html::encode($model->original_name) ?></h5>
                            <p class="text-muted">Preview not available for this file type</p>
                            <?= Html::a('<i class="fas fa-download me-2"></i>Download to View', ['download', 'id' => $model->id], [
                                'class' => 'btn btn-primary'
                            ]) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- File Details -->
            <div class="card cms-card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        File Information
                    </h6>
                </div>
                <div class="card-body">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-cms detail-view'],
                        'attributes' => [
                            'original_name:text:Original Name',
                            'filename:text:System Name',
                            [
                                'attribute' => 'mime_type',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    $typeColors = [
                                        'image' => 'success',
                                        'video' => 'primary',
                                        'audio' => 'info',
                                        'application' => 'warning',
                                        'text' => 'secondary',
                                    ];
                                    $type = explode('/', $model->mime_type)[0];
                                    $color = $typeColors[$type] ?? 'secondary';
                                    return '<span class="badge bg-' . $color . '">' . Html::encode($model->mime_type) . '</span>';
                                },
                            ],
                            [
                                'attribute' => 'size',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    return $model->getHumanSize();
                                },
                            ],
                            [
                                'attribute' => 'uploader_id',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    return $model->uploader ? Html::encode($model->uploader->username) : 'Unknown';
                                },
                                'label' => 'Uploaded By',
                            ],
                            [
                                'attribute' => 'created_at',
                                'format' => 'raw',
                                'value' => function ($model) {
                                    return '<div>' . date('M j, Y', $model->created_at) . '</div>' .
                                           '<small class="text-muted">' . date('g:i A', $model->created_at) . '</small>';
                                },
                                'label' => 'Upload Date',
                            ],
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
</div>