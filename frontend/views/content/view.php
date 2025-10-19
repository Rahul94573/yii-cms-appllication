<?php

/** @var yii\web\View $this */
/** @var common\models\Content $model */

use yii\helpers\Html;
use yii\helpers\HtmlPurifier;

$this->title = $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Content', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="content-view">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-file-alt me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">
                <?php
                $statusConfig = [
                    'published' => ['class' => 'success', 'icon' => 'globe'],
                    'draft' => ['class' => 'warning', 'icon' => 'edit'],
                    'archived' => ['class' => 'secondary', 'icon' => 'archive'],
                ];
                $config = $statusConfig[$model->status] ?? ['class' => 'secondary', 'icon' => 'question'];
                ?>
                <span class="badge bg-<?= $config['class'] ?>">
                    <i class="fas fa-<?= $config['icon'] ?> me-1"></i>
                    <?= Html::encode(ucfirst($model->status)) ?>
                </span>
                
                <?php if ($model->author): ?>
                    <span class="ms-2">
                        <i class="fas fa-user me-1"></i>
                        by <?= Html::encode($model->author->username) ?>
                    </span>
                <?php endif; ?>
                
                <span class="ms-2">
                    <i class="fas fa-calendar me-1"></i>
                    <?= date('F j, Y', $model->created_at) ?>
                </span>
            </p>
        </div>
        <div class="btn-group">
            <?= Html::a('<i class="fas fa-edit me-2"></i>Edit', ['update', 'id' => $model->id], [
                'class' => 'btn btn-cms-primary',
                'encode' => false
            ]) ?>
            <?= Html::a('<i class="fas fa-external-link-alt me-2"></i>Public View', ['public-view', 'slug' => $model->slug], [
                'class' => 'btn btn-outline-info',
                'target' => '_blank',
                'encode' => false
            ]) ?>
            <?= Html::a('<i class="fas fa-trash me-2"></i>Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger btn-delete',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this content?',
                    'method' => 'post',
                ],
                'encode' => false
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Content Display -->
            <div class="card cms-card mb-4">
                <div class="card-body">
                    <?php if ($model->excerpt): ?>
                    <div class="alert alert-light border-start border-primary border-4 mb-4">
                        <h6 class="alert-heading">
                            <i class="fas fa-quote-left me-2"></i>
                            Excerpt
                        </h6>
                        <p class="mb-0 fst-italic"><?= Html::encode($model->excerpt) ?></p>
                    </div>
                    <?php endif; ?>

                    <div class="content-body">
                        <?= HtmlPurifier::process($model->body) ?>
                    </div>
                </div>
            </div>

            <!-- Content Information -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Content Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Slug:</strong>
                        <div class="text-muted">
                            <code><?= Html::encode($model->slug) ?></code>
                        </div>
                    </div>

                    <?php if ($model->excerpt): ?>
                    <div class="mb-0">
                        <strong>Excerpt:</strong>
                        <div class="text-muted"><?= Html::encode($model->excerpt) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Content Statistics -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>
                        Content Statistics
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="cms-stats-number text-primary">
                                <?= str_word_count(strip_tags($model->body)) ?>
                            </div>
                            <small class="text-muted">Words</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="cms-stats-number text-success">
                                <?= strlen(strip_tags($model->body)) ?>
                            </div>
                            <small class="text-muted">Characters</small>
                        </div>
                        <div class="col-6">
                            <div class="cms-stats-number text-info">
                                <?= substr_count($model->body, '<p>') ?>
                            </div>
                            <small class="text-muted">Paragraphs</small>
                        </div>
                        <div class="col-6">
                            <div class="cms-stats-number text-warning">
                                <?= preg_match_all('/<img[^>]+>/i', $model->body) ?>
                            </div>
                            <small class="text-muted">Images</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Details -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Content Details
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Slug</small>
                        <div class="fw-bold">
                            <i class="fas fa-link me-1"></i>
                            <?= Html::encode($model->slug) ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted">Status</small>
                        <div class="fw-bold">
                            <span class="badge bg-<?= $config['class'] ?>">
                                <i class="fas fa-<?= $config['icon'] ?> me-1"></i>
                                <?= Html::encode(ucfirst($model->status)) ?>
                            </span>
                        </div>
                    </div>

                    <?php if ($model->status === 'published'): ?>
                    <div class="mb-3">
                        <small class="text-muted">Status Changed</small>
                        <div class="fw-bold">
                            <i class="fas fa-calendar me-1"></i>
                            <?= date('F j, Y \a\t g:i A', $model->updated_at) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <small class="text-muted">Created</small>
                        <div class="fw-bold">
                            <i class="fas fa-plus me-1"></i>
                            <?= date('F j, Y \a\t g:i A', $model->created_at) ?>
                        </div>
                    </div>

                    <div class="mb-0">
                        <small class="text-muted">Last Updated</small>
                        <div class="fw-bold">
                            <i class="fas fa-clock me-1"></i>
                            <?= date('F j, Y \a\t g:i A', $model->updated_at) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <?php if ($model->status === 'draft'): ?>
                            <?= Html::a('<i class="fas fa-globe me-2"></i>Publish', ['publish', 'id' => $model->id], [
                                'class' => 'btn btn-success btn-sm',
                                'data-method' => 'post',
                                'encode' => false
                            ]) ?>
                        <?php elseif ($model->status === 'published'): ?>
                            <?= Html::a('<i class="fas fa-edit me-2"></i>Unpublish', ['unpublish', 'id' => $model->id], [
                                'class' => 'btn btn-warning btn-sm',
                                'data-method' => 'post',
                                'encode' => false
                            ]) ?>
                        <?php endif; ?>

                        <?php if ($model->status !== 'archived'): ?>
                            <?= Html::a('<i class="fas fa-archive me-2"></i>Archive', ['archive', 'id' => $model->id], [
                                'class' => 'btn btn-secondary btn-sm',
                                'data-method' => 'post',
                                'data-confirm' => 'Are you sure you want to archive this content?',
                                'encode' => false
                            ]) ?>
                        <?php else: ?>
                            <?= Html::a('<i class="fas fa-undo me-2"></i>Restore', ['restore', 'id' => $model->id], [
                                'class' => 'btn btn-info btn-sm',
                                'data-method' => 'post',
                                'encode' => false
                            ]) ?>
                        <?php endif; ?>

                        <hr class="my-2">

                        <?= Html::a('<i class="fas fa-copy me-2"></i>Duplicate', ['duplicate', 'id' => $model->id], [
                            'class' => 'btn btn-outline-primary btn-sm',
                            'encode' => false
                        ]) ?>

                        <?= Html::a('<i class="fas fa-download me-2"></i>Export', ['export', 'id' => $model->id], [
                            'class' => 'btn btn-outline-secondary btn-sm',
                            'encode' => false
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.content-body {
    line-height: 1.8;
    font-size: 1.1rem;
}

.content-body h1,
.content-body h2,
.content-body h3,
.content-body h4,
.content-body h5,
.content-body h6 {
    margin-top: 2rem;
    margin-bottom: 1rem;
    font-weight: 600;
}

.content-body p {
    margin-bottom: 1.5rem;
}

.content-body img {
    max-width: 100%;
    height: auto;
    border-radius: 0.375rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.content-body blockquote {
    border-left: 4px solid #0d6efd;
    padding-left: 1rem;
    margin: 1.5rem 0;
    font-style: italic;
    color: #6c757d;
}

.content-body pre {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 1rem;
    overflow-x: auto;
}

.content-body code {
    background-color: #f8f9fa;
    padding: 0.2rem 0.4rem;
    border-radius: 0.25rem;
    font-size: 0.875em;
}

.cms-stats-number {
    font-size: 1.5rem;
    font-weight: bold;
}
</style>