<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\PasswordResetRequestForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Reset Password';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-key fa-3x text-warning mb-3"></i>
            <h2 class="mb-2">Reset Password</h2>
            <p class="text-muted">Enter your email address and we'll send you a link to reset your password</p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'request-password-reset-form',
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
            <?= Html::submitButton('<i class="fas fa-paper-plane me-2"></i>Send Reset Link', [
                'class' => 'btn btn-warning btn-lg',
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
    background: linear-gradient(135deg, #ffeaa7 0%, #fab1a0 100%);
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
    border-color: #ffc107;
    box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.1);
}

.auth-form .btn-warning {
    background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s ease;
    color: #fff;
}

.auth-form .btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255, 193, 7, 0.3);
    color: #fff;
}

.auth-links {
    text-align: center;
    margin-top: 20px;
}

.auth-links a {
    color: #fd7e14;
    text-decoration: none;
}

.auth-links a:hover {
    color: #e55a00;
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
