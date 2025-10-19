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
    ]); ?>

    <div class="row">
        <div class="col-lg-8">
            <!-- Main Content -->
            <div class="card mb-4">
                <div class="card-header">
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
                        'id' => 'content-title'
                    ])->label('Title') ?>

                    <?= $form->field($model, 'slug')->textInput([
                        'maxlength' => true,
                        'class' => 'form-control',
                        'placeholder' => 'auto-generated-from-title',
                        'id' => 'content-slug'
                    ])->label('Slug') ?>

                    <?= $form->field($model, 'excerpt')->textarea([
                        'rows' => 3,
                        'class' => 'form-control',
                        'placeholder' => 'Brief description or excerpt (optional)...'
                    ])->label('Excerpt') ?>

                    <?= $form->field($model, 'body')->textarea([
                        'rows' => 15,
                        'class' => 'form-control',
                        'id' => 'content-body'
                    ])->label('Content Body') ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Publish Settings -->
            <div class="card mb-4">
                <div class="card-header">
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

                    <div class="d-grid gap-2 mt-3">
                        <?= Html::submitButton($model->isNewRecord ? 'Create Content' : 'Update Content', [
                            'class' => 'btn btn-primary'
                        ]) ?>
                        
                        <?= Html::a('Cancel', ['index'], [
                            'class' => 'btn btn-outline-secondary'
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<?php
// Register TinyMCE CDN
$this->registerJsFile('https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js');

// Register the initialization script with proper dependency
$script = "
// Simple TinyMCE initialization
tinymce.init({
    selector: '#content-body',
    height: 400,
    menubar: false,
    branding: false,
    promotion: false,
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'help', 'wordcount'
    ],
    toolbar: 'undo redo | blocks | bold italic forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help | fullscreen | code',
    content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, sans-serif; font-size: 14px; line-height: 1.6; }',
    setup: function (editor) {
        editor.on('init', function () {
            console.log('TinyMCE initialized successfully');
        });
    }
});

// Auto-generate slug from title
$('#content-title').on('input', function() {
    if ($('#content-slug').val() === '') {
        var title = $(this).val();
        var slug = title.toLowerCase()
            .replace(/[^\w ]+/g, '')
            .replace(/ +/g, '-')
            .replace(/^-+|-+$/g, '');
        $('#content-slug').val(slug);
    }
});
";

$this->registerJs($script, \yii\web\View::POS_READY);
?>

<style>
.form-control-lg {
    font-size: 1.25rem;
    font-weight: 600;
}

.tox-tinymce {
    border-radius: 0.375rem;
}
</style>