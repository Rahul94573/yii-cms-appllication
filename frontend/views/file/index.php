<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\FileSearch $searchModel */

use common\models\File;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

$this->title = 'File Management';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="file-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-folder me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Upload and manage your media files</p>
        </div>
        <div class="btn-group">
            <button type="button" class="btn btn-cms-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="fas fa-upload me-2"></i>Upload Files
            </button>
            <button type="button" class="btn btn-outline-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown">
                <span class="visually-hidden">Toggle Dropdown</span>
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#" id="toggle-grid-view"><i class="fas fa-th me-2"></i>Grid View</a></li>
                <li><a class="dropdown-item" href="#" id="toggle-list-view"><i class="fas fa-list me-2"></i>List View</a></li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item" href="#" onclick="alert('Bulk download feature coming soon!')"><i class="fas fa-download me-2"></i>Download All</a></li>
            </ul>
        </div>
    </div>

    <!-- File Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-primary"><?= $totalFiles ?></div>
                            <div class="text-muted">Total Files</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-file fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-success"><?= $imageFiles ?></div>
                            <div class="text-muted">Images</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-image fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-info"><?= $documentFiles ?></div>
                            <div class="text-muted">Documents</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-file-alt fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-warning"><?= Yii::$app->formatter->asShortSize($totalSize) ?></div>
                            <div class="text-muted">Storage Used</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-hdd fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- File Browser -->
    <div class="card cms-card">
        <div class="card-header bg-light">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-folder-open me-2"></i>
                        File Browser
                    </h6>
                </div>
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-md-8">
                            <input type="text" class="form-control form-control-sm search-input"
                                placeholder="Search files..." data-search-target="#file-browser">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select form-select-sm" id="file-type-filter">
                                <option value="">All Types</option>
                                <option value="image">Images</option>
                                <option value="document">Documents</option>
                                <option value="video">Videos</option>
                                <option value="audio">Audio</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <!-- Grid View -->
            <div id="grid-view" class="file-grid p-3">
                <div class="row" id="file-browser">
                    <?php if ($dataProvider->getTotalCount() > 0): ?>
                        <?php foreach ($dataProvider->getModels() as $model): ?>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <div class="file-grid-item border rounded p-2 searchable-item">
                                    <div class="file-grid-preview mb-2">
                                        <?php if ($model->isImage()): ?>
                                            <img src="<?= $model->getUrl() ?>" 
                                                 class="file-grid-thumbnail" 
                                                 alt="<?= Html::encode($model->original_name) ?>"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="file-grid-icon" style="display: none;">
                                                <?= $this->render('_file_icon', ['model' => $model]) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="file-grid-icon">
                                                <?= $this->render('_file_icon', ['model' => $model]) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="file-grid-info">
                                        <div class="file-name small fw-bold text-truncate" title="<?= Html::encode($model->original_name) ?>">
                                            <?= Html::encode($model->original_name) ?>
                                        </div>
                                        <div class="file-size text-muted small">
                                            <?= Yii::$app->formatter->asShortSize($model->size) ?>
                                        </div>
                                        <div class="file-actions mt-2">
                                            <div class="btn-group btn-group-sm w-100">
                                                <button type="button" class="btn btn-outline-info file-preview" 
                                                    data-file-url="<?= $model->getUrl() ?>"
                                                    data-file-name="<?= Html::encode($model->original_name) ?>"
                                                    data-file-type="<?= $model->mime_type ?>"
                                                    title="Preview">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <a href="<?= Url::to(['download', 'id' => $model->id]) ?>" 
                                                   class="btn btn-outline-success" title="Download">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <?php if ($model->canDelete()): ?>
                                                <a href="<?= Url::to(['delete', 'id' => $model->id]) ?>" 
                                                   class="btn btn-outline-danger btn-delete" 
                                                   title="Delete"
                                                   data-method="post"
                                                   data-confirm="Are you sure you want to delete this file?">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No files uploaded yet. Click "Upload Files" to get started.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- List View -->
            <div id="list-view" class="d-none">
                <?php Pjax::begin(['id' => 'file-pjax']); ?>

                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel,
                    'id' => 'file-grid',
                    'tableOptions' => ['class' => 'table table-cms mb-0'],
                    'headerRowOptions' => ['class' => 'table-light'],
                    'rowOptions' => function ($model, $key, $index, $grid) {
                        return ['class' => 'searchable-item'];
                    },
                    'columns' => [
                        [
                            'class' => 'yii\grid\CheckboxColumn',
                            'headerOptions' => ['style' => 'width: 50px'],
                            'checkboxOptions' => function ($model, $key, $index, $column) {
                                return ['value' => $model->id];
                            },
                            'header' => Html::checkBox('select-all', false, ['class' => 'select-all-checkbox']),
                        ],
                        [
                            'attribute' => 'filename',
                            'format' => 'raw',
                            'value' => function ($model) {
                                $icon = $this->render('_file_icon', ['model' => $model]);
                                $preview = '';
                                if (in_array(strtolower(pathinfo($model->filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                    $preview = '<img src="' . $model->getUrl() . '" class="file-thumbnail me-2" alt="' . Html::encode($model->original_name) . '" onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">' .
                                              '<div class="file-icon me-2" style="display: none;">' . $icon . '</div>';
                                } else {
                                    $preview = '<div class="file-icon me-2">' . $icon . '</div>';
                                }

                                return '<div class="d-flex align-items-center">' .
                                    $preview .
                                    '<div>' .
                                    '<div class="fw-bold">' . Html::encode($model->original_name) . '</div>' .
                                    '<small class="text-muted">' . Html::encode($model->filename) . '</small>' .
                                    '</div>' .
                                    '</div>';
                            },
                            'headerOptions' => ['style' => 'width: 40%'],
                        ],
                        [
                            'attribute' => 'mime_type',
                            'format' => 'raw',
                            'value' => function ($model) {
                                $typeColors = [
                                    'image' => 'success',
                                    'video' => 'primary',
                                    'audio' => 'info',
                                    'application' => 'warning',
                                    'text' => 'secondary',
                                ];
                                $type = explode('/', $model->mime_type)[0];
                                $color = $typeColors[$type] ?? 'secondary';
                                return '<span class="badge bg-' . $color . '">' . Html::encode($model->mime_type) . '</span>';
                            },
                            'headerOptions' => ['style' => 'width: 150px'],
                        ],
                        [
                            'attribute' => 'size',
                            'format' => 'raw',
                            'value' => function ($model) {
                                return '<span class="text-nowrap">' . Yii::$app->formatter->asShortSize($model->size) . '</span>';
                            },
                            'headerOptions' => ['style' => 'width: 100px'],
                        ],
                        [
                            'attribute' => 'created_at',
                            'format' => 'raw',
                            'value' => function ($model) {
                                return '<div class="text-nowrap">' .
                                    '<div class="small">' . date('M j, Y', $model->created_at) . '</div>' .
                                    '<small class="text-muted">' . date('g:i A', $model->created_at) . '</small>' .
                                    '</div>';
                            },
                            'headerOptions' => ['style' => 'width: 120px'],
                        ],
                        [
                            'class' => ActionColumn::class,
                            'template' => '{view} {download} {delete}',
                            'buttons' => [
                                'view' => function ($url, $model, $key) {
                                    return Html::a('<i class="fas fa-eye"></i>', '#', [
                                        'class' => 'btn btn-sm btn-outline-info me-1 file-preview',
                                        'title' => 'Preview',
                                        'data-bs-toggle' => 'tooltip',
                                        'data-file-url' => $model->getUrl(),
                                        'data-file-name' => $model->original_name,
                                        'data-file-type' => $model->mime_type,
                                    ]);
                                },
                                'download' => function ($url, $model, $key) {
                                    return Html::a('<i class="fas fa-download"></i>', ['download', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-success me-1',
                                        'title' => 'Download',
                                        'data-bs-toggle' => 'tooltip',
                                    ]);
                                },
                                'delete' => function ($url, $model, $key) {
                                    return Html::a('<i class="fas fa-trash"></i>', ['delete', 'id' => $model->id], [
                                        'class' => 'btn btn-sm btn-outline-danger btn-delete',
                                        'title' => 'Delete',
                                        'data-bs-toggle' => 'tooltip',
                                        'data-method' => 'post',
                                        'data-confirm' => 'Are you sure you want to delete this file?',
                                    ]);
                                },
                            ],
                            'headerOptions' => ['style' => 'width: 120px'],
                            'contentOptions' => ['class' => 'text-center'],
                        ],
                    ],
                ]); ?>

                <?php Pjax::end(); ?>
            </div>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-upload me-2"></i>
                    Upload Files
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="file-upload-area" id="file-drop-zone">
                    <div class="file-upload-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <h5>Drag & Drop Files Here</h5>
                    <p class="text-muted">or click to browse files</p>
                    <div class="upload-limits text-muted small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        Max file size: 10MB | Supported: Images, Documents, Videos, Audio
                    </div>
                    <input type="file" id="file-input" multiple class="d-none" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.txt,.zip,.rar">
                    <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('file-input').click()">
                        <i class="fas fa-folder-open me-2"></i>Browse Files
                    </button>
                </div>

                <div id="upload-progress" class="mt-4 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Upload Progress</h6>
                        <div class="upload-stats">
                            <span class="badge bg-info" id="upload-count">0 files</span>
                            <span class="badge bg-secondary" id="upload-size">0 MB</span>
                        </div>
                    </div>

                    <!-- Overall Progress -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-muted">Overall Progress</small>
                            <small class="text-muted" id="overall-progress-text">0%</small>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated"
                                id="overall-progress-bar" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- Individual File Progress -->
                    <div id="upload-list"></div>

                    <!-- Upload Summary -->
                    <div id="upload-summary" class="mt-3 d-none">
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <span id="summary-text">Upload completed successfully!</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-cms-primary" id="start-upload" disabled>
                    <i class="fas fa-upload me-2"></i>Start Upload
                </button>
            </div>
        </div>
    </div>
</div>

<!-- File Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="preview-title">File Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center" id="preview-content">
                <!-- Preview content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" class="btn btn-primary" id="preview-download">
                    <i class="fas fa-download me-2"></i>Download
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    .file-thumbnail {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 0.375rem;
    }

    .file-icon {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f8f9fa;
        border-radius: 0.375rem;
        font-size: 1.5rem;
        border: 1px solid #e9ecef;
    }

    .file-grid-item {
        border: 2px solid transparent;
        border-radius: 0.5rem;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background-color: #fff;
    }

    .file-grid-item:hover {
        border-color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.05);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    .file-grid-item.selected {
        border-color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.1);
    }

    .file-grid-thumbnail {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .file-grid-icon {
        width: 100px;
        height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f8f9fa;
        border-radius: 0.5rem;
        font-size: 3rem;
        margin: 0 auto 0.5rem auto;
        color: #6c757d;
    }

    .file-name {
        font-size: 0.875rem;
        line-height: 1.2;
        max-height: 2.4em;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .file-actions .btn-group-sm .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }

    /* Enhanced File Upload Styles */
    .file-upload-area {
        border: 2px dashed #dee2e6;
        border-radius: 0.5rem;
        padding: 3rem 2rem;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .file-upload-area:hover {
        border-color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.05);
    }

    .file-upload-area.dragover {
        border-color: #0d6efd;
        background-color: rgba(13, 110, 253, 0.1);
        transform: scale(1.02);
    }

    .file-upload-icon {
        font-size: 3rem;
        color: #6c757d;
        margin-bottom: 1rem;
    }

    .file-upload-area.dragover .file-upload-icon {
        color: #0d6efd;
    }

    .upload-limits {
        background-color: #f8f9fa;
        padding: 0.5rem 1rem;
        border-radius: 0.25rem;
        display: inline-block;
    }

    .file-upload-item {
        background-color: #f8f9fa;
        transition: all 0.3s ease;
    }

    .file-upload-item .file-icon {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #fff;
        border-radius: 0.375rem;
        font-size: 1.25rem;
    }

    .upload-progress-container .progress {
        background-color: #e9ecef;
    }

    .upload-result .alert-sm {
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
    }

    .upload-stats .badge {
        margin-left: 0.25rem;
    }

    #overall-progress-bar {
        transition: width 0.3s ease;
    }

    .file-upload-item:hover {
        background-color: #e9ecef;
    }

    /* Animation for file items */
    .file-upload-item {
        animation: slideInUp 0.3s ease-out;
    }

    @keyframes slideInUp {
        from {
            transform: translateY(20px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>

<?php
// Register the file manager JavaScript
$this->registerJsFile('@web/js/file-manager.js', ['depends' => [\yii\web\JqueryAsset::class]]);

// Pass upload URL to JavaScript
$uploadUrl = \yii\helpers\Url::to(['file/upload-single']);
$this->registerJs("window.fileUploadUrl = '{$uploadUrl}';", \yii\web\View::POS_HEAD);
?>