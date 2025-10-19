<?php

/** @var yii\web\View $this */
/** @var common\models\Content $model */
/** @var yii\widgets\ActiveForm $form */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

?>

<div class="content-form">
    <?php $form = ActiveForm::begin([
        'id' => 'content-form',
        'options' => [
            'class' => 'auto-save ajax-form', 
            'data-auto-save-url' => \yii\helpers\Url::to(['auto-save']),
            'data-ajax' => 'true'
        ],
    ]); ?>

    <div class="row" id="content-editor-row">
        <div class="col-lg-8" id="content-editor-col">
            <!-- Main Content -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Content
                    </h6>
                </div>
                <div class="card-body">
                    <?= $form->field($model, 'title')->textInput([
                        'maxlength' => true,
                        'class' => 'form-control form-control-lg',
                        'placeholder' => 'Enter content title...',
                        'id' => 'content-title',
                        'required' => true
                    ])->label(false) ?>

                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-link"></i>
                            </span>
                            <?= $form->field($model, 'slug', ['template' => '{input}{error}'])->textInput([
                                'maxlength' => true,
                                'class' => 'form-control',
                                'placeholder' => 'auto-generated-from-title',
                                'id' => 'content-slug',
                                'data-validate' => 'slug'
                            ]) ?>
                            <button type="button" class="btn btn-outline-secondary" id="generate-slug">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <div class="form-text">
                            URL-friendly version of the title. Leave empty to auto-generate.
                        </div>
                    </div>

                    <?= $form->field($model, 'excerpt')->textarea([
                        'rows' => 3,
                        'class' => 'form-control',
                        'placeholder' => 'Brief description or excerpt (optional)...'
                    ]) ?>

                    <div class="mb-3">
                        <label class="form-label">Content Body</label>
                        <?= $form->field($model, 'body', ['template' => '{input}{error}'])->textarea([
                            'rows' => 15,
                            'class' => 'form-control rich-text-editor',
                            'id' => 'content-body'
                        ]) ?>
                        <div class="form-text">
                            Use the rich text editor to format your content.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Settings -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-cog me-2"></i>
                        Additional Settings
                    </h6>
                </div>
                <div class="card-body">
                    <div class="form-text">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            SEO fields and advanced settings will be available in a future update.
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Preview Panel (hidden by default) -->
        <div class="col-lg-6 d-none" id="live-preview-col">
            <div class="card cms-card h-100">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-eye me-2"></i>
                        Live Preview
                    </h6>
                </div>
                <div class="card-body">
                    <div id="live-preview" class="preview-container">
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-eye fa-3x mb-3"></i>
                            <p>Start typing to see live preview</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4" id="content-sidebar-col">
            <!-- Publish Settings -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-cog me-2"></i>
                        Publish Settings
                    </h6>
                </div>
                <div class="card-body">
                    <?= $form->field($model, 'status')->dropDownList([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ], [
                        'class' => 'form-select'
                    ]) ?>

                    <div class="form-text mb-3">
                        <small class="text-muted">
                            <strong>Draft:</strong> Not visible to public<br>
                            <strong>Published:</strong> Live and visible<br>
                            <strong>Archived:</strong> Hidden but preserved
                        </small>
                    </div>

                    <div class="form-text mb-3">
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i>
                            Content will be published immediately when status is set to published.
                        </small>
                    </div>

                    <div class="d-grid gap-2">
                        <?= Html::submitButton($model->isNewRecord ? '<i class="fas fa-plus me-2"></i>Create Content' : '<i class="fas fa-save me-2"></i>Update Content', [
                            'class' => 'btn btn-cms-primary',
                            'encode' => false
                        ]) ?>
                        
                        <?php if (!$model->isNewRecord): ?>
                            <?= Html::a('<i class="fas fa-eye me-2"></i>Preview', ['view', 'id' => $model->id], [
                                'class' => 'btn btn-outline-info',
                                'target' => '_blank',
                                'encode' => false
                            ]) ?>
                        <?php endif; ?>
                        
                        <?= Html::a('<i class="fas fa-times me-2"></i>Cancel', ['index'], [
                            'class' => 'btn btn-outline-secondary',
                            'encode' => false
                        ]) ?>
                    </div>
                </div>
            </div>

            <!-- Content Info -->
            <?php if (!$model->isNewRecord): ?>
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Content Info
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Created</small>
                        <div class="fw-bold">
                            <?= date('F j, Y \a\t g:i A', $model->created_at) ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <small class="text-muted">Last Updated</small>
                        <div class="fw-bold">
                            <?= date('F j, Y \a\t g:i A', $model->updated_at) ?>
                        </div>
                    </div>
                    
                    <?php if ($model->author): ?>
                    <div class="mb-3">
                        <small class="text-muted">Author</small>
                        <div class="fw-bold">
                            <i class="fas fa-user me-1"></i>
                            <?= Html::encode($model->author->username) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-0">
                        <small class="text-muted">Word Count</small>
                        <div class="fw-bold" id="word-count">
                            <i class="fas fa-file-word me-1"></i>
                            <span>0</span> words
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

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
                        <button type="button" class="btn btn-outline-primary btn-sm" id="save-draft">
                            <i class="fas fa-save me-2"></i>Save as Draft
                        </button>
                        
                        <button type="button" class="btn btn-outline-success btn-sm" id="publish-now">
                            <i class="fas fa-globe me-2"></i>Publish Now
                        </button>
                        
                        <button type="button" class="btn btn-outline-info btn-sm" id="preview-content">
                            <i class="fas fa-eye me-2"></i>Preview
                        </button>
                        
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="toggle-live-preview">
                            <i class="fas fa-columns me-2"></i>Live Preview
                        </button>
                        
                        <hr class="my-2">
                        
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="insert-media">
                            <i class="fas fa-image me-2"></i>Insert Media
                        </button>
                        
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="insert-link">
                            <i class="fas fa-link me-2"></i>Insert Link
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<!-- Enhanced TinyMCE Rich Text Editor -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
<script src="<?= Yii::getAlias('@web') ?>/js/tinymce-config.js"></script>

<script>
$(document).ready(function() {
    // Initialize TinyMCE directly if CMS object is not available
    if (typeof CMS === 'undefined' || !CMS.TinyMCE) {
        // Fallback initialization
        tinymce.init({
            selector: '#content-body',
            height: 500,
            menubar: false,
            branding: false,
            promotion: false,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | bold italic forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help | fullscreen',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
            setup: function (editor) {
                editor.on('input', function () {
                    updateWordCount();
                });
            }
        });
    } else {
        // Initialize Enhanced TinyMCE
        CMS.TinyMCE.init('#content-body', {
        height: 500,
        branding: false,
        promotion: false,
        toolbar_mode: 'sliding',
        quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',
        quickbars_insert_toolbar: 'quickimage quicktable | hr',
        contextmenu: 'link image table',
        
        // Custom toolbar for CMS
        toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image media | table | code fullscreen',
        
        // Auto-save configuration
        autosave_ask_before_unload: true,
        autosave_interval: '30s',
        
        // Image upload
        images_upload_handler: function (blobInfo, success, failure, progress) {
            var xhr, formData;
            xhr = new XMLHttpRequest();
            xhr.withCredentials = false;
            xhr.open('POST', '<?= \yii\helpers\Url::to(['/file/upload-editor-image']) ?>');
            
            xhr.upload.onprogress = function (e) {
                progress(e.loaded / e.total * 100);
            };
            
            xhr.onload = function() {
                var json;
                if (xhr.status === 403) {
                    failure('HTTP Error: ' + xhr.status, { remove: true });
                    return;
                }
                if (xhr.status < 200 || xhr.status >= 300) {
                    failure('HTTP Error: ' + xhr.status);
                    return;
                }
                json = JSON.parse(xhr.responseText);
                if (!json || typeof json.location != 'string') {
                    failure('Invalid JSON: ' + xhr.responseText);
                    return;
                }
                success(json.location);
            };
            
            xhr.onerror = function () {
                failure('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
            };
            
            formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());
            xhr.send(formData);
        }
        });

    // Auto-generate slug from title
    $('#content-title').on('input', function() {
        if ($('#content-slug').val() === '') {
            generateSlug();
        }
    });

    $('#generate-slug').on('click', function() {
        generateSlug();
    });

    function generateSlug() {
        var title = $('#content-title').val();
        var slug = title.toLowerCase()
            .replace(/[^\w ]+/g, '')
            .replace(/ +/g, '-')
            .replace(/^-+|-+$/g, '');
        $('#content-slug').val(slug);
    }

    // Word count
    function updateWordCount() {
        var content = tinymce.get('content-body').getContent({format: 'text'});
        var wordCount = content.trim().split(/\s+/).length;
        if (content.trim() === '') wordCount = 0;
        $('#word-count span').text(wordCount);
    }

    // Quick actions
    $('#save-draft').on('click', function() {
        $('#content-status').val('draft');
        $('#content-form').submit();
    });

    $('#publish-now').on('click', function() {
        $('#content-status').val('published');
        $('#content-form').submit();
    });

    $('#preview-content').on('click', function() {
        var form = $('#content-form');
        var originalAction = form.attr('action');
        var originalTarget = form.attr('target');
        
        form.attr('action', form.attr('action').replace(/create|update/, 'preview'));
        form.attr('target', '_blank');
        form.submit();
        
        form.attr('action', originalAction);
        if (originalTarget) {
            form.attr('target', originalTarget);
        } else {
            form.removeAttr('target');
        }
    });

    $('#insert-media').on('click', function() {
        // Open media browser (would integrate with file management)
        CMS.showNotification('Media browser integration coming soon', 'info');
    });

    $('#insert-link').on('click', function() {
        var url = prompt('Enter URL:');
        if (url) {
            var text = prompt('Enter link text:', url);
            if (text) {
                tinymce.get('content-body').execCommand('mceInsertContent', false, '<a href="' + url + '">' + text + '</a>');
            }
        }
    });

    // Live preview toggle
    $('#toggle-live-preview').on('click', function() {
        var $previewCol = $('#live-preview-col');
        var $editorCol = $('#content-editor-col');
        var $sidebarCol = $('#content-sidebar-col');
        var $button = $(this);
        
        if ($previewCol.hasClass('d-none')) {
            // Show live preview
            $previewCol.removeClass('d-none');
            $editorCol.removeClass('col-lg-8').addClass('col-lg-6');
            $sidebarCol.removeClass('col-lg-4').addClass('col-lg-6').addClass('d-lg-none');
            $button.html('<i class="fas fa-times me-2"></i>Hide Preview');
            $button.removeClass('btn-outline-secondary').addClass('btn-outline-danger');
        } else {
            // Hide live preview
            $previewCol.addClass('d-none');
            $editorCol.removeClass('col-lg-6').addClass('col-lg-8');
            $sidebarCol.removeClass('col-lg-6 d-lg-none').addClass('col-lg-4');
            $button.html('<i class="fas fa-columns me-2"></i>Live Preview');
            $button.removeClass('btn-outline-danger').addClass('btn-outline-secondary');
        }
    });

    // Auto-save notification
    var originalAutoSave = window.autoSaveForm;
    window.autoSaveForm = function() {
        // Save TinyMCE content first
        if (tinymce.get('content-body')) {
            tinymce.get('content-body').save();
        }
        
        if (originalAutoSave) {
            originalAutoSave();
        }
    };

    // Initial word count
    setTimeout(updateWordCount, 1000);
});
</script>

<style>
.rich-text-editor {
    min-height: 400px;
}

.tox-tinymce {
    border-radius: 0.375rem;
}

.form-control-lg {
    font-size: 1.5rem;
    font-weight: 600;
    border: none;
    border-bottom: 2px solid #dee2e6;
    border-radius: 0;
    padding-left: 0;
    padding-right: 0;
}

.form-control-lg:focus {
    border-bottom-color: #0d6efd;
    box-shadow: none;
}

.preview-container {
    max-height: 600px;
    overflow-y: auto;
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 1rem;
    background-color: #fff;
}

.preview-title {
    color: #212529;
    margin-bottom: 1rem;
}

.preview-excerpt {
    font-style: italic;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #dee2e6;
}

.preview-body {
    line-height: 1.6;
}

.preview-body h1, .preview-body h2, .preview-body h3, 
.preview-body h4, .preview-body h5, .preview-body h6 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
}

.preview-body p {
    margin-bottom: 1rem;
}

.preview-body img {
    max-width: 100%;
    height: auto;
    border-radius: 0.375rem;
}

#auto-save-indicator .alert-sm {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

#active-editors-indicator {
    animation: slideInRight 0.3s ease-out;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>