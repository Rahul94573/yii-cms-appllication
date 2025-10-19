<?php

/** @var yii\web\View $this */
/** @var common\models\Content $model */

use yii\helpers\Html;

$this->title = 'Create Content';
$this->params['breadcrumbs'][] = ['label' => 'Content', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="content-create">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-plus me-2 text-success"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Create new content for your site</p>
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