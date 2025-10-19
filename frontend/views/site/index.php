<?php

/** @var yii\web\View $this */

use yii\helpers\Html;

$this->title = 'Dashboard';
$this->params['breadcrumbs'][] = $this->title;

// Get current tenant information
$currentTenant = null;
$tenantName = 'Multi-Tenant CMS';
if (!Yii::$app->user->isGuest && isset(Yii::$app->user->identity->tenant)) {
    $currentTenant = Yii::$app->user->identity->tenant;
    $tenantName = $currentTenant->name ?? 'Multi-Tenant CMS';
}
?>

<?php if (Yii::$app->user->isGuest): ?>
<!-- Guest user welcome page -->
<div class="site-index">
    <div class="cms-header text-center">
        <div class="container">
            <h1 class="display-4 mb-3">
                <i class="fas fa-globe me-3"></i>
                Welcome to Multi-Tenant CMS
            </h1>
            <p class="lead mb-4">A powerful, flexible content management system designed for multiple organizations</p>
            <div class="d-flex justify-content-center gap-3">
                <?= Html::a('<i class="fas fa-sign-in-alt me-2"></i>Login', ['/site/login'], [
                    'class' => 'btn btn-light btn-lg',
                    'encode' => false
                ]) ?>
                <?= Html::a('<i class="fas fa-info-circle me-2"></i>Learn More', ['/site/about'], [
                    'class' => 'btn btn-outline-light btn-lg',
                    'encode' => false
                ]) ?>
            </div>
        </div>
    </div>

    <div class="container mt-5">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card cms-card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-3x text-primary mb-3"></i>
                        <h4>Multi-Tenant Architecture</h4>
                        <p class="text-muted">Manage multiple organizations with complete data isolation and security.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 mb-4">
                <div class="card cms-card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-edit fa-3x text-success mb-3"></i>
                        <h4>Rich Content Management</h4>
                        <p class="text-muted">Create and edit content with our powerful rich text editor and media management.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 mb-4">
                <div class="card cms-card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-shield-alt fa-3x text-warning mb-3"></i>
                        <h4>Role-Based Security</h4>
                        <p class="text-muted">Comprehensive role-based access control with detailed audit logging.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Authenticated user dashboard -->
<div class="dashboard">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-tachometer-alt me-2 text-primary"></i>
                Dashboard
            </h1>
            <p class="text-muted mb-0">Welcome back, <?= Html::encode(Yii::$app->user->identity->username) ?>!</p>
        </div>
        <div class="text-end">
            <small class="text-muted">
                <i class="fas fa-building me-1"></i>
                <?= Html::encode($tenantName) ?>
            </small>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number">0</div>
                            <div class="text-muted">Total Content</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-file-alt fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number">0</div>
                            <div class="text-muted">Media Files</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-folder fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (Yii::$app->user->can('manageUsers')): ?>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number">0</div>
                            <div class="text-muted">Users</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-users fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number">0</div>
                            <div class="text-muted">Published</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-globe fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php if (Yii::$app->user->can('manageContent')): ?>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <?= Html::a('<i class="fas fa-plus me-2"></i>New Content', ['/content/create'], [
                                'class' => 'btn btn-cms-primary w-100',
                                'encode' => false
                            ]) ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (Yii::$app->user->can('manageFiles')): ?>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <?= Html::a('<i class="fas fa-upload me-2"></i>Upload Files', ['/file/upload'], [
                                'class' => 'btn btn-outline-primary w-100',
                                'encode' => false
                            ]) ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (Yii::$app->user->can('manageUsers')): ?>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <?= Html::a('<i class="fas fa-user-plus me-2"></i>Add User', ['/user/create'], [
                                'class' => 'btn btn-outline-success w-100',
                                'encode' => false
                            ]) ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-lg-3 col-md-6 mb-3">
                            <?= Html::a('<i class="fas fa-cog me-2"></i>Settings', ['/user/profile'], [
                                'class' => 'btn btn-outline-secondary w-100',
                                'encode' => false
                            ]) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-clock me-2"></i>
                        Recent Activity
                    </h5>
                    <?php if (Yii::$app->user->can('manageUsers')): ?>
                        <?= Html::a('View All', ['/audit-log/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-history fa-3x mb-3"></i>
                        <p>No recent activity to display.</p>
                        <small>Activity will appear here as you use the system.</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        System Info
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Tenant</small>
                        <div class="fw-bold"><?= Html::encode($tenantName) ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted">Your Role</small>
                        <div class="fw-bold text-capitalize">
                            <?= Html::encode(Yii::$app->user->identity->role ?? 'User') ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted">Last Login</small>
                        <div class="fw-bold">
                            <?= date('M j, Y g:i A') ?>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="fas fa-shield-alt me-1"></i>
                            Secure Multi-Tenant CMS
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
