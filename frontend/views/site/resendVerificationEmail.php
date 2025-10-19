<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\ResendVerificationEmailForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Resend Verification Email';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-envelope fa-3x text-info mb-3"></i>
            <h2 class="mb-2">Resend Verification Email</h2>
            <p class="text-muted">Please fill out your email. A verification email will be sent there.</p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'resend-verification-email-form',
            'options' => ['class' => 'auth-form'],
        ]); ?>

        <div class="form-floating mb-3">
            <?= $form->field($model, 'email', ['template' => '{input}{label}{error}'])->textInput([
                'autofocus' => true,
                'placeholder' => 'Email Address',
                'class' => 'form-control',
                'type' => 'email',
                'id' => 'email'
            ])->label('Email Address', ['class' => 'form-label']) ?>
        </div>

        <div class="d-grid mb-3">
            <?= Html::submitButton('<i class="fas fa-paper-plane me-2"></i>Send Verification Email', [
                'class' => 'btn btn-info btn-lg',
                'encode' => false
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>

        <div class="auth-links">
            <div>
                <small class="text-muted">
                    Remember your password? 
                    <?= Html::a('Sign in here', ['site/login'], [
                        'class' => 'text-decoration-none fw-bold'
                    ]) ?>
                </small>
            </div>
        </div>
    </div>
</div>

<style>
body {
    margin: 0;
    padding: 0;
    background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
    min-height: 100vh;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.auth-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.auth-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 12px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    padding: 40px;
    width: 100%;
    max-width: 400px;
    border: none;
}

.auth-header {
    text-align: center;
    margin-bottom: 30px;
}

.auth-header h2 {
    color: #333;
    font-weight: 600;
}

.auth-form .form-floating {
    margin-bottom: 20px;
}

.auth-form .form-control {
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 16px;
    transition: all 0.3s ease;
}

.auth-form .form-control:focus {
    border-color: #17a2b8;
    box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
}

.auth-form .btn-info {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s ease;
    color: #fff;
}

.auth-form .btn-info:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(23, 162, 184, 0.3);
    color: #fff;
}

.auth-links {
    text-align: center;
    margin-top: 20px;
}

.auth-links a {
    color: #17a2b8;
    text-decoration: none;
}

.auth-links a:hover {
    color: #138496;
    text-decoration: underline;
}

.invalid-feedback {
    display: block;
    color: #dc3545;
    font-size: 14px;
    margin-top: 5px;
}

@media (max-width: 576px) {
    .auth-container {
        padding: 15px;
    }
    
    .auth-card {
        padding: 30px 20px;
    }
}
</style>
