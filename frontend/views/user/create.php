<?php

/** @var yii\web\View $this */
/** @var common\models\User $model */

use yii\helpers\Html;

$this->title = 'Create User';
$this->params['breadcrumbs'][] = ['label' => 'Users', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-create">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-user-plus me-2 text-success"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Add a new user to the system</p>
        </div>
    </div>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>
</div>