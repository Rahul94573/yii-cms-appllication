<?php

namespace frontend\widgets;

use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * Rich Text Editor Widget
 * Supports TinyMCE and CKEditor
 */
class RichTextEditor extends Widget
{
    const EDITOR_TINYMCE = 'tinymce';
    const EDITOR_CKEDITOR = 'ckeditor';
    
    /**
     * @var string Editor type (tinymce or ckeditor)
     */
    public $editor = self::EDITOR_TINYMCE;
    
    /**
     * @var string Textarea ID
     */
    public $id;
    
    /**
     * @var string Textarea name
     */
    public $name;
    
    /**
     * @var string Textarea value
     */
    public $value = '';
    
    /**
     * @var array HTML options for textarea
     */
    public $options = [];
    
    /**
     * @var array Editor configuration
     */
    public $config = [];
    
    /**
     * @var int Editor height
     */
    public $height = 400;
    
    /**
     * @var bool Enable auto-save
     */
    public $autoSave = true;
    
    /**
     * @var bool Enable file upload
     */
    public $enableUpload = true;
    
    /**
     * @var string Upload URL
     */
    public $uploadUrl = '/file/upload-editor-image';

    public function init()
    {
        parent::init();
        
        if (!$this->id) {
            $this->id = $this->getId();
        }
        
        // Default options
        $this->options = array_merge([
            'id' => $this->id,
            'class' => 'form-control rich-text-editor',
            'rows' => 10
        ], $this->options);
    }

    public function run()
    {
        $this->registerAssets();
        
        // Render textarea
        if ($this->name) {
            $textarea = Html::textarea($this->name, $this->value, $this->options);
        } else {
            $textarea = Html::textarea($this->id, $this->value, $this->options);
        }
        
        return $textarea;
    }

    protected function registerAssets()
    {
        $view = $this->getView();
        
        if ($this->editor === self::EDITOR_TINYMCE) {
            $this->registerTinyMCE($view);
        } elseif ($this->editor === self::EDITOR_CKEDITOR) {
            $this->registerCKEditor($view);
        }
    }

    protected function registerTinyMCE($view)
    {
        // Register TinyMCE CDN (self-hosted version without API key requirement)
        $view->registerJsFile('https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js', [
            'position' => View::POS_HEAD
        ]);
        
        // Register custom config
        $view->registerJsFile('@web/js/tinymce-config.js', [
            'depends' => [\yii\web\JqueryAsset::class],
            'position' => View::POS_END
        ]);
        
        // Build configuration
        $config = array_merge([
            'height' => $this->height,
            'autosave_ask_before_unload' => $this->autoSave,
            'images_upload_url' => $this->enableUpload ? $this->uploadUrl : false,
        ], $this->config);
        
        $configJson = Json::encode($config);
        
        $js = "
        $(document).ready(function() {
            // Wait for TinyMCE to load
            function initTinyMCE() {
                if (typeof tinymce !== 'undefined') {
                    if (typeof CMS !== 'undefined' && CMS.TinyMCE) {
                        CMS.TinyMCE.init('#{$this->id}', {$configJson});
                    } else {
                        // Fallback initialization
                        tinymce.init(Object.assign({
                            selector: '#{$this->id}',
                            height: {$this->height},
                            menubar: false,
                            branding: false,
                            promotion: false,
                            plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount',
                            toolbar: 'undo redo | blocks | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help | fullscreen'
                        }, {$configJson}));
                    }
                } else {
                    // Retry after 100ms if TinyMCE not loaded yet
                    setTimeout(initTinyMCE, 100);
                }
            }
            
            initTinyMCE();
        });
        ";
        
        $view->registerJs($js, View::POS_READY);
    }

    protected function registerCKEditor($view)
    {
        // Register CKEditor CDN
        $view->registerJsFile('https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js', [
            'position' => View::POS_HEAD
        ]);
        
        // Register custom config
        $view->registerJsFile('@web/js/ckeditor-config.js', [
            'depends' => [\yii\web\JqueryAsset::class],
            'position' => View::POS_END
        ]);
        
        // Build configuration
        $config = array_merge([
            'simpleUpload' => [
                'uploadUrl' => $this->enableUpload ? $this->uploadUrl : false
            ]
        ], $this->config);
        
        $configJson = Json::encode($config);
        
        $js = "
        $(document).ready(function() {
            // Wait for CKEditor to load
            function initCKEditor() {
                if (typeof ClassicEditor !== 'undefined') {
                    if (typeof CMS !== 'undefined' && CMS.CKEditor) {
                        CMS.CKEditor.init('#{$this->id}', {$configJson});
                    } else {
                        // Fallback initialization
                        ClassicEditor
                            .create(document.querySelector('#{$this->id}'), {$configJson})
                            .then(editor => {
                                window.ckeditorInstance = editor;
                            })
                            .catch(error => {
                                console.error('CKEditor initialization failed:', error);
                            });
                    }
                } else {
                    // Retry after 100ms if CKEditor not loaded yet
                    setTimeout(initCKEditor, 100);
                }
            }
            
            initCKEditor();
        });
        ";
        
        $view->registerJs($js, View::POS_READY);
    }

    /**
     * Create TinyMCE editor
     */
    public static function widget($config = [])
    {
        $config['editor'] = self::EDITOR_TINYMCE;
        return parent::widget($config);
    }

    /**
     * Create CKEditor editor
     */
    public static function ckeditor($config = [])
    {
        $config['editor'] = self::EDITOR_CKEDITOR;
        return parent::widget($config);
    }

    /**
     * Create TinyMCE editor
     */
    public static function tinymce($config = [])
    {
        $config['editor'] = self::EDITOR_TINYMCE;
        return parent::widget($config);
    }
}