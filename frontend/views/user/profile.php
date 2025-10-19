<?php

/** @var yii\web\View $this */
/** @var common\models\User $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'My Profile';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-profile">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-user-circle me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Manage your account settings and preferences</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-user-edit me-2"></i>
                        Profile Information
                    </h6>
                </div>
                <div class="card-body">
                    <?php $form = ActiveForm::begin([
                        'id' => 'profile-form',
                        'options' => ['class' => 'needs-validation', 'novalidate' => true],
                    ]); ?>

                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'username')->textInput([
                                'maxlength' => true,
                                'class' => 'form-control',
                                'readonly' => true
                            ])->hint('Username cannot be changed') ?>
                        </div>
                        
                        <div class="col-md-6">
                            <?= $form->field($model, 'email')->textInput([
                                'maxlength' => true,
                                'type' => 'email',
                                'class' => 'form-control',
                                'placeholder' => 'Enter email address'
                            ]) ?>
                        </div>
                    </div>

                    <hr class="my-4">
                    
                    <h6 class="mb-3">
                        <i class="fas fa-key me-2"></i>
                        Change Password
                    </h6>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Leave password fields empty to keep your current password.
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'current_password')->passwordInput([
                                'class' => 'form-control',
                                'placeholder' => 'Enter current password'
                            ])->label('Current Password') ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'new_password')->passwordInput([
                                'class' => 'form-control',
                                'placeholder' => 'Enter new password',
                                'minlength' => 6
                            ])->label('New Password') ?>
                        </div>
                        
                        <div class="col-md-6">
                            <?= $form->field($model, 'new_password_repeat')->passwordInput([
                                'class' => 'form-control',
                                'placeholder' => 'Confirm new password'
                            ])->label('Confirm New Password') ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <?= Html::submitButton('<i class="fas fa-save me-2"></i>Update Profile', [
                            'class' => 'btn btn-cms-primary',
                            'encode' => false
                        ]) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Account Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="avatar-circle mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                            <i class="fas fa-user"></i>
                        </div>
                        <h5 class="mb-1"><?= Html::encode($model->username) ?></h5>
                        <p class="text-muted mb-0"><?= Html::encode($model->email) ?></p>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <small class="text-muted">Role</small>
                        <div class="fw-bold">
                            <?php
                            $roleColors = [
                                'admin' => 'danger',
                                'editor' => 'warning',
                                'viewer' => 'info',
                            ];
                            $color = $roleColors[$model->role] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $color ?>">
                                <i class="fas fa-user-tag me-1"></i>
                                <?= Html::encode(ucfirst($model->role)) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted">Member Since</small>
                        <div class="fw-bold">
                            <?= date('F j, Y', $model->created_at) ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted">Last Updated</small>
                        <div class="fw-bold">
                            <?= date('F j, Y', $model->updated_at) ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-shield-alt me-2"></i>
                        Your Permissions
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    $permissions = [];
                    switch ($model->role) {
                        case 'admin':
                            $permissions = [
                                'Manage Users' => 'fas fa-users text-danger',
                                'Manage Content' => 'fas fa-file-alt text-primary',
                                'Manage Files' => 'fas fa-folder text-success',
                                'View Audit Logs' => 'fas fa-history text-info',
                            ];
                            break;
                        case 'editor':
                            $permissions = [
                                'Manage Content' => 'fas fa-file-alt text-primary',
                                'Manage Files' => 'fas fa-folder text-success',
                            ];
                            break;
                        case 'viewer':
                            $permissions = [
                                'View Content' => 'fas fa-eye text-muted',
                            ];
                            break;
                    }
                    ?>
                    
                    <?php if (!empty($permissions)): ?>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($permissions as $permission => $icon): ?>
                                <li class="mb-2">
                                    <i class="<?= $icon ?> me-2"></i>
                                    <?= $permission ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted mb-0">No specific permissions assigned.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Password validation
    $('#profile-form').on('submit', function(e) {
        var currentPassword = $('#user-current_password').val();
        var newPassword = $('#user-new_password').val();
        var newPasswordRepeat = $('#user-new_password_repeat').val();
        
        // If trying to change password
        if (newPassword || newPasswordRepeat || currentPassword) {
            if (!currentPassword) {
                e.preventDefault();
                CMS.showNotification('Current password is required to change password', 'error');
                return false;
            }
            
            if (!newPassword) {
                e.preventDefault();
                CMS.showNotification('New password is required', 'error');
                return false;
            }
            
            if (newPassword !== newPasswordRepeat) {
                e.preventDefault();
                CMS.showNotification('New passwords do not match', 'error');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                CMS.showNotification('New password must be at least 6 characters long', 'error');
                return false;
            }
        }
    });
});
</script>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(45deg, #007bff, #6610f2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 16px;
}
</style>