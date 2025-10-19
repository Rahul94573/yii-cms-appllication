<?php

/** @var yii\web\View $this */
/** @var common\models\Content $model */
/** @var yii\widgets\ActiveForm $form */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
use frontend\widgets\RichTextEditor;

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
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Content Editor
                    </h6>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="editor-type" id="editor-tinymce" value="tinymce" checked>
                        <label class="btn btn-outline-primary" for="editor-tinymce">TinyMCE</label>
                        
                        <input type="radio" class="btn-check" name="editor-type" id="editor-ckeditor" value="ckeditor">
                        <label class="btn btn-outline-primary" for="editor-ckeditor">CKEditor</label>
                    </div>
                </div>
                <div class="card-body">
                    <?= $form->field($model, 'title')->textInput([
                        'maxlength' => true,
                        'class' => 'form-control form-control-lg',
                        'placeholder' => 'Enter your content title...',
                        'id' => 'content-title',
                        'required' => true
                    ])->label(false) ?>

                    <div class="mb-3">
                        <label class="form-label">URL Slug</label>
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
                            <button type="button" class="btn btn-outline-secondary" id="generate-slug" title="Generate from title">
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
                        <label class="form-label d-flex justify-content-between align-items-center">
                            <span>Content Body</span>
                            <small class="text-muted">
                                <span id="word-count-inline">0 words</span> | 
                                <span id="char-count-inline">0 characters</span>
                            </small>
                        </label>
                        
                        <!-- TinyMCE Editor -->
                        <div id="tinymce-container">
                            <?= RichTextEditor::tinymce([
                                'name' => Html::getInputName($model, 'body'),
                                'value' => $model->body,
                                'id' => 'content-body-tinymce',
                                'height' => 500,
                                'autoSave' => true,
                                'enableUpload' => true,
                                'config' => [
                                    'toolbar_mode' => 'sliding',
                                    'quickbars_selection_toolbar' => 'bold italic | quicklink h2 h3 blockquote',
                                    'quickbars_insert_toolbar' => 'quickimage quicktable | hr',
                                    'contextmenu' => 'link image table',
                                    'content_css' => Yii::getAlias('@web') . '/css/editor-content.css',
                                    'templates' => [
                                        [
                                            'title' => 'Article Template',
                                            'description' => 'Standard article layout',
                                            'content' => '<h1>Article Title</h1><p><em>Brief introduction...</em></p><h2>Section Heading</h2><p>Your content here...</p>'
                                        ],
                                        [
                                            'title' => 'News Post',
                                            'description' => 'News article format',
                                            'content' => '<h1>Breaking News: Headline</h1><p><strong>Location, Date</strong> - Lead paragraph...</p>'
                                        ]
                                    ]
                                ]
                            ]) ?>
                        </div>
                        
                        <!-- CKEditor (hidden by default) -->
                        <div id="ckeditor-container" style="display: none;">
                            <?= RichTextEditor::ckeditor([
                                'name' => Html::getInputName($model, 'body'),
                                'value' => $model->body,
                                'id' => 'content-body-ckeditor',
                                'height' => 500,
                                'autoSave' => true,
                                'enableUpload' => true,
                                'config' => [
                                    'placeholder' => 'Start writing your amazing content here...',
                                    'toolbar' => [
                                        'items' => [
                                            'heading', '|',
                                            'bold', 'italic', 'underline', 'strikethrough', '|',
                                            'link', 'uploadImage', 'mediaEmbed', '|',
                                            'bulletedList', 'numberedList', 'todoList', '|',
                                            'outdent', 'indent', '|',
                                            'blockQuote', 'insertTable', '|',
                                            'textColor', 'backgroundColor', '|',
                                            'codeBlock', 'code', '|',
                                            'undo', 'redo', '|',
                                            'sourceEditing', 'fullScreen'
                                        ]
                                    ]
                                ]
                            ]) ?>
                        </div>
                        
                        <div class="form-text">
                            Use the rich text editor to format your content. Switch between TinyMCE and CKEditor using the buttons above.
                        </div>
                    </div>
                </div>
            </div>

            <!-- SEO and Meta Settings -->
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-search me-2"></i>
                        SEO & Meta Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Meta Description</label>
                                <textarea class="form-control" rows="3" placeholder="Brief description for search engines (150-160 characters recommended)"></textarea>
                                <div class="form-text">
                                    <span class="text-muted">0/160 characters</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Keywords</label>
                                <input type="text" class="form-control" placeholder="keyword1, keyword2, keyword3">
                                <div class="form-text">Separate keywords with commas</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Featured Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" placeholder="Image URL or select from media library">
                                    <button type="button" class="btn btn-outline-secondary" id="select-featured-image">
                                        <i class="fas fa-image"></i>
                                    </button>
                                </div>
                            </div>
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

                    <div class="d-grid gap-2">
                        <?= Html::submitButton($model->isNewRecord ? '<i class="fas fa-plus me-2"></i>Create Content' : '<i class="fas fa-save me-2"></i>Update Content', [
                            'class' => 'btn btn-cms-primary',
                            'encode' => false
                        ]) ?>
                        
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-success" id="save-and-publish">
                                <i class="fas fa-globe me-2"></i>Save & Publish
                            </button>
                            <button type="button" class="btn btn-outline-info" id="save-draft">
                                <i class="fas fa-save me-2"></i>Save Draft
                            </button>
                        </div>
                        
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
                        <div class="col-6">
                            <div class="border-end">
                                <div class="h4 mb-0" id="word-count">0</div>
                                <small class="text-muted">Words</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="h4 mb-0" id="char-count">0</div>
                            <small class="text-muted">Characters</small>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="border-end">
                                <div class="h6 mb-0" id="reading-time">0 min</div>
                                <small class="text-muted">Reading Time</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="h6 mb-0" id="paragraph-count">0</div>
                            <small class="text-muted">Paragraphs</small>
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
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="insert-media">
                            <i class="fas fa-image me-2"></i>Insert Media
                        </button>
                        
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="insert-link">
                            <i class="fas fa-link me-2"></i>Insert Link
                        </button>
                        
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="insert-table">
                            <i class="fas fa-table me-2"></i>Insert Table
                        </button>
                        
                        <hr class="my-2">
                        
                        <button type="button" class="btn btn-outline-info btn-sm" id="preview-content">
                            <i class="fas fa-eye me-2"></i>Preview
                        </button>
                        
                        <button type="button" class="btn btn-outline-warning btn-sm" id="spell-check">
                            <i class="fas fa-spell-check me-2"></i>Spell Check
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<script>
$(document).ready(function() {
    let currentEditor = 'tinymce';
    
    // Editor switching
    $('input[name="editor-type"]').on('change', function() {
        const newEditor = $(this).val();
        switchEditor(currentEditor, newEditor);
        currentEditor = newEditor;
    });
    
    function switchEditor(from, to) {
        // Get content from current editor
        let content = '';
        if (from === 'tinymce' && tinymce.get('content-body-tinymce')) {
            content = tinymce.get('content-body-tinymce').getContent();
            tinymce.get('content-body-tinymce').destroy();
        } else if (from === 'ckeditor' && window.ckeditorInstance) {
            content = window.ckeditorInstance.getData();
            window.ckeditorInstance.destroy();
        }
        
        // Switch containers
        if (to === 'tinymce') {
            $('#ckeditor-container').hide();
            $('#tinymce-container').show();
            // Reinitialize TinyMCE with content
            setTimeout(() => {
                if (typeof CMS !== 'undefined' && CMS.TinyMCE) {
                    CMS.TinyMCE.init('#content-body-tinymce');
                    if (content) {
                        tinymce.get('content-body-tinymce').setContent(content);
                    }
                }
            }, 100);
        } else if (to === 'ckeditor') {
            $('#tinymce-container').hide();
            $('#ckeditor-container').show();
            // Reinitialize CKEditor with content
            setTimeout(() => {
                if (typeof CMS !== 'undefined' && CMS.CKEditor) {
                    CMS.CKEditor.init('#content-body-ckeditor').then(editor => {
                        if (content) {
                            editor.setData(content);
                        }
                    });
                }
            }, 100);
        }
    }
    
    // Auto-generate slug from title
    $('#content-title').on('input', function() {
        if ($('#content-slug').val() === '') {
            generateSlug();
        }
    });

    $('#generate-slug').on('click', generateSlug);

    function generateSlug() {
        const title = $('#content-title').val();
        const slug = title.toLowerCase()
            .replace(/[^\w ]+/g, '')
            .replace(/ +/g, '-')
            .replace(/^-+|-+$/g, '');
        $('#content-slug').val(slug);
    }
    
    // Content statistics
    function updateStatistics() {
        let content = '';
        if (currentEditor === 'tinymce' && tinymce.get('content-body-tinymce')) {
            content = tinymce.get('content-body-tinymce').getContent({format: 'text'});
        } else if (currentEditor === 'ckeditor' && window.ckeditorInstance) {
            content = window.ckeditorInstance.getData().replace(/<[^>]*>/g, '');
        }
        
        const wordCount = content.trim() ? content.trim().split(/\s+/).length : 0;
        const charCount = content.length;
        const readingTime = Math.ceil(wordCount / 200); // Average reading speed
        const paragraphCount = content.split(/\n\s*\n/).length;
        
        $('#word-count').text(wordCount);
        $('#char-count').text(charCount);
        $('#word-count-inline').text(wordCount + ' words');
        $('#char-count-inline').text(charCount + ' characters');
        $('#reading-time').text(readingTime + ' min');
        $('#paragraph-count').text(paragraphCount);
    }
    
    // Update statistics periodically
    setInterval(updateStatistics, 2000);
    
    // Quick actions
    $('#save-draft').on('click', function() {
        $('#content-status').val('draft');
        $('#content-form').submit();
    });

    $('#save-and-publish').on('click', function() {
        $('#content-status').val('published');
        $('#content-form').submit();
    });
    
    // Initialize statistics
    setTimeout(updateStatistics, 1000);
});
</script>

<style>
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

.btn-check:checked + .btn-outline-primary {
    background-color: #0d6efd;
    border-color: #0d6efd;
    color: #fff;
}

.rich-text-editor {
    min-height: 400px;
}

.cms-card {
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
}

.cms-card .card-header {
    background-color: #f8f9fc;
    border-bottom: 1px solid #e3e6f0;
}
</style>