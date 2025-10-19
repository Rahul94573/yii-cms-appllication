<?php
/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\FileSearch $searchModel */

use common\models\File;
use yii\helpers\Html;
use yii\helpers\Url;

$files = $dataProvider->getModels();
?>

<div class="fm-file-browser">
    <?php if (empty($files)): ?>
        <div class="text-center py-4">
            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
            <p class="text-muted">No files found</p>
        </div>
    <?php else: ?>
        <?php foreach ($files as $file): ?>
            <div class="fm-file-item border rounded p-2 mb-2" 
                 data-file-id="<?= $file->id ?>"
                 data-file-name="<?= Html::encode($file->original_name) ?>"
                 data-file-url="<?= $file->getUrl() ?>"
                 data-file-type="<?= Html::encode($file->mime_type) ?>">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <?php if ($file->isImage()): ?>
                            <img src="<?= $file->getUrl() ?>" class="fm-file-thumbnail" alt="<?= Html::encode($file->original_name) ?>">
                        <?php else: ?>
                            <div class="fm-file-icon">
                                <?= $this->render('_file_icon', ['model' => $file]) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col">
                        <div class="fw-bold small"><?= Html::encode($file->original_name) ?></div>
                        <div class="text-muted small">
                            <?= Yii::$app->formatter->asShortSize($file->size) ?> • 
                            <?= Yii::$app->formatter->asRelativeTime($file->created_at) ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <span class="badge bg-secondary small"><?= Html::encode($file->getExtension()) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if ($dataProvider->pagination->pageCount > 1): ?>
            <div class="text-center mt-3">
                <nav>
                    <?= \yii\widgets\LinkPager::widget([
                        'pagination' => $dataProvider->pagination,
                        'options' => ['class' => 'pagination pagination-sm justify-content-center'],
                        'linkOptions' => ['class' => 'page-link'],
                        'activePageCssClass' => 'active',
                        'disabledPageCssClass' => 'disabled',
                        'prevPageLabel' => '<i class="fas fa-chevron-left"></i>',
                        'nextPageLabel' => '<i class="fas fa-chevron-right"></i>',
                    ]) ?>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>