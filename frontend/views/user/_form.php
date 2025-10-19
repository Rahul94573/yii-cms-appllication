<?php

/** @var yii\web\View $this */
/** @var common\models\User $model */
/** @var yii\widgets\ActiveForm $form */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

?>

<div class="user-form">
    <div class="card cms-card">
        <div class="card-header bg-light">
            <h6 class="card-title mb-0">
                <i class="fas fa-user-edit me-2"></i>
                User Information
            </h6>
        </div>
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'id' => 'user-form',
                'options' => [
                    'class' => 'needs-validation ajax-form', 
                    'novalidate' => true,
                    'data-ajax' => 'true'
                ],
            ]); ?>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'username')->textInput([
                        'maxlength' => true,
                        'class' => 'form-control',
                        'placeholder' => 'Enter username',
                        'required' => true,
                        'data-validate' => 'username'
                    ]) ?>
                </div>
                
                <div class="col-md-6">
                    <?= $form->field($model, 'email')->textInput([
                        'maxlength' => true,
                        'type' => 'email',
                        'class' => 'form-control',
                        'placeholder' => 'Enter email address',
                        'required' => true
                    ]) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'role')->dropDownList([
                        'viewer' => 'Viewer',
                        'editor' => 'Editor',
                        'admin' => 'Administrator',
                    ], [
                        'class' => 'form-select',
                        'prompt' => 'Select a role...'
                    ]) ?>
                    <div class="form-text">
                        <small class="text-muted">
                            <strong>Viewer:</strong> Can view published content<br>
                            <strong>Editor:</strong> Can create and edit content, manage files<br>
                            <strong>Admin:</strong> Full access to all features
                        </small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <?= $form->field($model, 'status')->dropDownList([
                        \common\models\User::STATUS_ACTIVE => 'Active',
                        \common\models\User::STATUS_INACTIVE => 'Inactive',
                    ], [
                        'class' => 'form-select'
                    ]) ?>
                    <div class="form-text">
                        <small class="text-muted">
                            Inactive users cannot log in to the system
                        </small>
                    </div>
                </div>
            </div>

            <?php if ($model->isNewRecord): ?>
            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'password')->passwordInput([
                        'class' => 'form-control',
                        'placeholder' => 'Enter password',
                        'minlength' => 6,
                        'required' => true
                    ]) ?>
                    <div class="form-text">
                        <small class="text-muted">
                            Password must be at least 6 characters long
                        </small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <?= $form->field($model, 'password_repeat')->passwordInput([
                        'class' => 'form-control',
                        'placeholder' => 'Confirm password',
                        'required' => true
                    ]) ?>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Password:</strong> Leave password fields empty to keep the current password.
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'new_password')->passwordInput([
                        'class' => 'form-control',
                        'placeholder' => 'Enter new password (optional)',
                        'minlength' => 6
                    ])->label('New Password (Optional)') ?>
                </div>
                
                <div class="col-md-6">
                    <?= $form->field($model, 'new_password_repeat')->passwordInput([
                        'class' => 'form-control',
                        'placeholder' => 'Confirm new password'
                    ])->label('Confirm New Password') ?>
                </div>
            </div>
            <?php endif; ?>

            <hr class="my-4">

            <div class="d-flex justify-content-between">
                <div>
                    <?= Html::a('<i class="fas fa-arrow-left me-2"></i>Back to List', ['index'], [
                        'class' => 'btn btn-outline-secondary',
                        'encode' => false
                    ]) ?>
                </div>
                
                <div class="btn-group">
                    <?= Html::submitButton($model->isNewRecord ? '<i class="fas fa-user-plus me-2"></i>Create User' : '<i class="fas fa-save me-2"></i>Update User', [
                        'class' => $model->isNewRecord ? 'btn btn-cms-primary' : 'btn btn-cms-primary',
                        'encode' => false
                    ]) ?>
                    
                    <?php if (!$model->isNewRecord): ?>
                        <?= Html::a('<i class="fas fa-eye me-2"></i>View', ['view', 'id' => $model->id], [
                            'class' => 'btn btn-outline-info',
                            'encode' => false
                        ]) ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Password confirmation validation
    $('#user-form').on('submit', function(e) {
        var password = $('#user-password').val();
        var passwordRepeat = $('#user-password_repeat').val();
        var newPassword = $('#user-new_password').val();
        var newPasswordRepeat = $('#user-new_password_repeat').val();
        
        // For new users
        if (password && password !== passwordRepeat) {
            e.preventDefault();
            CMS.showNotification('Passwords do not match', 'error');
            return false;
        }
        
        // For existing users
        if (newPassword && newPassword !== newPasswordRepeat) {
            e.preventDefault();
            CMS.showNotification('New passwords do not match', 'error');
            return false;
        }
        
        // Password strength check
        if ((password && password.length < 6) || (newPassword && newPassword.length < 6)) {
            e.preventDefault();
            CMS.showNotification('Password must be at least 6 characters long', 'error');
            return false;
        }
    });
    
    // Role selection helper
    $('#user-role').on('change', function() {
        var role = $(this).val();
        var helpText = '';
        
        switch(role) {
            case 'admin':
                helpText = '<i class="fas fa-crown text-warning me-1"></i> Full system access including user management';
                break;
            case 'editor':
                helpText = '<i class="fas fa-edit text-primary me-1"></i> Can create and manage content and files';
                break;
            case 'viewer':
                helpText = '<i class="fas fa-eye text-info me-1"></i> Read-only access to published content';
                break;
        }
        
        if (helpText) {
            if (!$('#role-help').length) {
                $(this).after('<div id="role-help" class="form-text mt-2"></div>');
            }
            $('#role-help').html(helpText);
        } else {
            $('#role-help').remove();
        }
    });
});
</script>