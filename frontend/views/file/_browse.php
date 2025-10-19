<?php

/** @var common\models\File[] $files */
/** @var string $type */

use yii\helpers\Html;

?>

<div class="file-browser-grid">
    <?php if (empty($files)): ?>
        <div class="text-center py-4">
            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
            <p class="text-muted">No files found</p>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($files as $file): ?>
                <div class="col-md-3 col-sm-4 col-6 mb-3">
                    <div class="file-browser-item" data-file-url="<?= Html::encode($file->getUrl()) ?>" data-file-name="<?= Html::encode($file->original_name) ?>">
                        <div class="file-browser-preview">
                            <?php if ($file->isImage()): ?>
                                <img src="<?= Html::encode($file->getUrl()) ?>" alt="<?= Html::encode($file->original_name) ?>" class="img-fluid">
                            <?php else: ?>
                                <div class="file-browser-icon">
                                    <?= $this->render('_file_icon', ['model' => $file]) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="file-browser-info">
                            <div class="file-name" title="<?= Html::encode($file->original_name) ?>">
                                <?= Html::encode(strlen($file->original_name) > 20 ? substr($file->original_name, 0, 17) . '...' : $file->original_name) ?>
                            </div>
                            <div class="file-size text-muted small">
                                <?= Yii::$app->formatter->asShortSize($file->size) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.file-browser-item {
    border: 2px solid transparent;
    border-radius: 0.5rem;
    padding: 0.75rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
}

.file-browser-item:hover {
    border-color: #0d6efd;
    background-color: rgba(13, 110, 253, 0.05);
}

.file-browser-preview {
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.5rem;
}

.file-browser-preview img {
    max-height: 80px;
    max-width: 100%;
    border-radius: 0.25rem;
}

.file-browser-icon {
    font-size: 2.5rem;
}

.file-browser-info {
    text-align: center;
}

.file-name {
    font-weight: 500;
    font-size: 0.875rem;
}
</style>

<script>
$(document).ready(function() {
    $('.file-browser-item').on('click', function() {
        var fileUrl = $(this).data('file-url');
        var fileName = $(this).data('file-name');
        
        if (typeof selectFile === 'function') {
            selectFile(fileUrl, fileName);
        }
    });
});
</script>