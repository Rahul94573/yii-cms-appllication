<?php

/** @var yii\web\View $this */
/** @var common\models\Content $model */

use yii\helpers\Html;

$this->title = 'Update Content: ' . $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Content', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="content-update">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-edit me-2 text-primary"></i>
                Update Content
            </h1>
            <p class="text-muted mb-0">Editing: <?= Html::encode($model->title) ?></p>
        </div>
        <div>
            <span class="badge bg-info">
                <i class="fas fa-save me-1"></i>
                Auto-save enabled
            </span>
        </div>
    </div>

    <?= $this->render('_form_simple', [
        'model' => $model,
    ]) ?>
</div>