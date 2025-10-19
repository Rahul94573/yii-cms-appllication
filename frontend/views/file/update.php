<?php

/** @var yii\web\View $this */
/** @var common\models\File $model */

use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Update File: ' . $model->original_name;
$this->params['breadcrumbs'][] = ['label' => 'Files', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->original_name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="file-update">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-edit me-2 text-primary"></i>
                Update File
            </h1>
            <p class="text-muted mb-0">Edit file information and metadata</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-2"></i>Back to File', ['view', 'id' => $model->id], [
                'class' => 'btn btn-outline-secondary'
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card cms-card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-file-edit me-2"></i>
                        File Information
                    </h6>
                </div>
                <div class="card-body">
                    <?php $form = ActiveForm::begin([
                        'options' => ['class' => 'cms-form'],
                    ]); ?>

                    <div class="row">
                        <div class="col-md-12">
                            <?= $form->field($model, 'original_name')->textInput([
                                'maxlength' => true,
                                'class' => 'form-control',
                                'placeholder' => 'Enter file name'
                            ])->label('File Name') ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">File Type</label>
                                <input type="text" class="form-control" value="<?= Html::encode($model->mime_type) ?>" readonly>
                                <div class="form-text">File type cannot be changed</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">File Size</label>
                                <input type="text" class="form-control" value="<?= $model->getHumanSize() ?>" readonly>
                                <div class="form-text">File size cannot be changed</div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">System Filename</label>
                                <input type="text" class="form-control" value="<?= Html::encode($model->filename) ?>" readonly>
                                <div class="form-text">System filename cannot be changed</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Upload Date</label>
                                <input type="text" class="form-control" value="<?= date('M j, Y g:i A', $model->created_at) ?>" readonly>
                                <div class="form-text">Upload date cannot be changed</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-4">
                        <?= Html::submitButton('<i class="fas fa-save me-2"></i>Save Changes', [
                            'class' => 'btn btn-cms-primary'
                        ]) ?>
                        <?= Html::a('<i class="fas fa-times me-2"></i>Cancel', ['view', 'id' => $model->id], [
                            'class' => 'btn btn-outline-secondary ms-2'
                        ]) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- File Preview -->
            <div class="card cms-card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-eye me-2"></i>
                        Preview
                    </h6>
                </div>
                <div class="card-body text-center">
                    <?php if ($model->isImage()): ?>
                        <img src="<?= $model->getUrl() ?>" class="img-fluid rounded" alt="<?= Html::encode($model->original_name) ?>" style="max-height: 200px;">
                    <?php else: ?>
                        <div class="file-preview-placeholder py-4">
                            <div class="fa-3x mb-2">
                                <?= $this->render('_file_icon', ['model' => $model]) ?>
                            </div>
                            <div class="small text-muted"><?= Html::encode($model->original_name) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>