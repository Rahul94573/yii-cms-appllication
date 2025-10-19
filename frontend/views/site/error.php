<?php

/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */
/** @var Exception $exception */

use yii\helpers\Html;

$this->title = $name;
?>
<div class="site-error">
    <div class="text-center py-5">
        <div class="mb-4">
            <i class="fas fa-exclamation-triangle fa-5x text-warning"></i>
        </div>
        
        <h1 class="display-4 mb-3"><?= Html::encode($this->title) ?></h1>

        <div class="alert alert-danger mx-auto" style="max-width: 600px;">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= nl2br(Html::encode($message)) ?>
        </div>

        <div class="mt-4">
            <p class="lead">
                The above error occurred while the web server was processing your request.
            </p>
            <p class="text-muted">
                Please contact us if you think this is a server error. Thank you.
            </p>
        </div>
        
        <div class="mt-4">
            <?= Html::a('<i class="fas fa-home me-2"></i>Go Home', ['/site/index'], [
                'class' => 'btn btn-primary btn-lg me-3',
                'encode' => false
            ]) ?>
            <?= Html::a('<i class="fas fa-arrow-left me-2"></i>Go Back', 'javascript:history.back()', [
                'class' => 'btn btn-outline-secondary btn-lg',
                'encode' => false
            ]) ?>
        </div>
    </div>
</div>
