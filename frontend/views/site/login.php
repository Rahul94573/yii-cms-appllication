<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \common\models\LoginForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Login';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-sign-in-alt fa-3x text-primary mb-3"></i>
            <h2 class="mb-2">Welcome Back</h2>
            <p class="text-muted">Please sign in to your account</p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'login-form',
            'options' => ['class' => 'auth-form'],
        ]); ?>

        <div class="form-floating mb-3">
            <?= $form->field($model, 'username', ['template' => '{input}{label}{error}'])->textInput([
                'autofocus' => true,
                'placeholder' => 'Username',
                'class' => 'form-control',
                'id' => 'username'
            ])->label('Username', ['class' => 'form-label']) ?>
        </div>

        <div class="form-floating mb-3">
            <?= $form->field($model, 'password', ['template' => '{input}{label}{error}'])->passwordInput([
                'placeholder' => 'Password',
                'class' => 'form-control',
                'id' => 'password'
            ])->label('Password', ['class' => 'form-label']) ?>
        </div>

        <div class="form-check mb-3">
            <?= $form->field($model, 'rememberMe', ['template' => '{input}{label}{error}'])->checkbox([
                'class' => 'form-check-input',
                'id' => 'remember-me'
            ], false)->label('Remember Me', ['class' => 'form-check-label']) ?>
        </div>

        <div class="d-grid mb-3">
            <?= Html::submitButton('<i class="fas fa-sign-in-alt me-2"></i>Sign In', [
                'class' => 'btn btn-primary btn-lg',
                'name' => 'login-button',
                'encode' => false
            ]) ?>
        </div>

        <?php ActiveForm::end(); ?>

        <div class="auth-links">
            <div class="mb-3">
                <small class="text-muted">
                    Forgot your password? 
                    <?= Html::a('Reset it here', ['site/request-password-reset'], [
                        'class' => 'text-decoration-none'
                    ]) ?>
                </small>
            </div>
            
            <div class="mb-3">
                <small class="text-muted">
                    Need verification email? 
                    <?= Html::a('Resend here', ['site/resend-verification-email'], [
                        'class' => 'text-decoration-none'
                    ]) ?>
                </small>
            </div>
            
            <hr class="my-4">
            
            <div>
                <small class="text-muted">
                    Don't have an account? 
                    <?= Html::a('Sign up here', ['site/signup'], [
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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.auth-form .form-check-input {
    border: 2px solid #e1e5e9;
}

.auth-form .form-check-input:checked {
    background-color: #667eea;
    border-color: #667eea;
}

.auth-form .btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.auth-form .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
}

.auth-links {
    text-align: center;
    margin-top: 20px;
}

.auth-links a {
    color: #667eea;
    text-decoration: none;
}

.auth-links a:hover {
    color: #764ba2;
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
