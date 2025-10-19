<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $stats array */
/* @var $recentContent common\models\Content[] */
/* @var $recentFiles common\models\File[] */
/* @var $user common\models\User */

$this->title = 'Dashboard';
?>

<div class="dashboard">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><?= Html::encode($this->title) ?></h1>
        <div class="btn-group" role="group">
            <?php if ($user->canManageContentRBAC() || $user->canManageOwnContent()): ?>
                <?= Html::a('<i class="fas fa-plus me-1"></i>New Post', ['content/create'], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
            <?php if ($user->canManageFilesRBAC()): ?>
                <?= Html::a('<i class="fas fa-upload me-1"></i>Upload File', ['file/upload'], ['class' => 'btn btn-outline-primary']) ?>
            <?php endif; ?>
            <?php if ($user->canManageUsersRBAC()): ?>
                <?= Html::a('<i class="fas fa-user-plus me-1"></i>Add User', ['user/create'], ['class' => 'btn btn-outline-primary']) ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $stats['content'] ?></h4>
                            <p class="card-text">Total Posts</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-file-alt fa-2x"></i>
                        </div>
                    </div>
                </div>
                <?php if ($user->canViewContent()): ?>
                    <div class="card-footer">
                        <?= Html::a('View All <i class="fas fa-arrow-right"></i>', ['content/index'], ['class' => 'text-white text-decoration-none']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $stats['published_content'] ?></h4>
                            <p class="card-text">Published</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $stats['files'] ?></h4>
                            <p class="card-text">Media Files</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-images fa-2x"></i>
                        </div>
                    </div>
                </div>
                <?php if ($user->canViewFiles()): ?>
                    <div class="card-footer">
                        <?= Html::a('View All <i class="fas fa-arrow-right"></i>', ['file/index'], ['class' => 'text-white text-decoration-none']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($user->canManageUsersRBAC()): ?>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="card-title"><?= $stats['users'] ?></h4>
                            <p class="card-text">Users</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <?= Html::a('Manage <i class="fas fa-arrow-right"></i>', ['user/index'], ['class' => 'text-white text-decoration-none']) ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row">
        <!-- Recent Content -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Posts</h5>
                    <?php if ($user->canViewContent()): ?>
                        <?= Html::a('View All', ['content/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($recentContent)): ?>
                        <p class="text-muted">No content yet.</p>
                        <?php if ($user->canManageContentRBAC() || $user->canManageOwnContent()): ?>
                            <?= Html::a('Create your first post', ['content/create'], ['class' => 'btn btn-primary']) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentContent as $content): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                <?= Html::a(Html::encode($content->title), ['content/view', 'id' => $content->id], ['class' => 'text-decoration-none']) ?>
                                            </h6>
                                            <p class="mb-1 text-muted small">
                                                by <?= Html::encode($content->author->username) ?>
                                            </p>
                                            <small class="text-muted">
                                                <?= Yii::$app->formatter->asRelativeTime($content->updated_at) ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?= $content->status === 'published' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst($content->status) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Files -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Files</h5>
                    <?php if ($user->canViewFiles()): ?>
                        <?= Html::a('View All', ['file/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($recentFiles)): ?>
                        <p class="text-muted">No files uploaded yet.</p>
                        <?php if ($user->canManageFilesRBAC()): ?>
                            <?= Html::a('Upload your first file', ['file/upload'], ['class' => 'btn btn-primary']) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentFiles as $file): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <?php if ($file->isImage()): ?>
                                                    <i class="fas fa-image text-primary"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-file text-secondary"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-1">
                                                    <?= Html::a(Html::encode($file->original_name), ['file/view', 'id' => $file->id], ['class' => 'text-decoration-none']) ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <?= $file->getHumanSize() ?> • <?= Yii::$app->formatter->asRelativeTime($file->created_at) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Welcome Message for New Users -->
    <?php if (empty($recentContent) && empty($recentFiles)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body text-center py-5">
                        <h3>Welcome to your CMS Dashboard!</h3>
                        <p class="lead">Get started by creating your first post or uploading some media files.</p>
                        <div class="mt-4">
                            <?php if ($user->canManageContentRBAC() || $user->canManageOwnContent()): ?>
                                <?= Html::a('<i class="fas fa-plus me-2"></i>Create First Post', ['content/create'], ['class' => 'btn btn-primary btn-lg me-3']) ?>
                            <?php endif; ?>
                            <?php if ($user->canManageFilesRBAC()): ?>
                                <?= Html::a('<i class="fas fa-upload me-2"></i>Upload Files', ['file/upload'], ['class' => 'btn btn-outline-primary btn-lg']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>