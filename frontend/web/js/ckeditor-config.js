/**
 * CKEditor Configuration for CMS
 */
window.CMS = window.CMS || {};

CMS.CKEditor = {
    /**
     * Default CKEditor configuration
     */
    defaultConfig: {
        toolbar: {
            items: [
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
        },
        language: 'en',
        image: {
            toolbar: [
                'imageTextAlternative',
                'imageStyle:inline',
                'imageStyle:block',
                'imageStyle:side'
            ]
        },
        table: {
            contentToolbar: [
                'tableColumn',
                'tableRow',
                'mergeTableCells'
            ]
        }
    },

    /**
     * Initialize CKEditor
     */
    init: function(selector, customConfig) {
        customConfig = customConfig || {};
        
        const config = Object.assign({}, this.defaultConfig, customConfig);
        
        return ClassicEditor
            .create(document.querySelector(selector), config)
            .then(editor => {
                // Store editor instance globally
                window.ckeditorInstance = editor;
                
                // Setup event listeners
                editor.model.document.on('change:data', () => {
                    this.updateWordCount(editor);
                });
                
                // Initial word count
                this.updateWordCount(editor);
                
                return editor;
            })
            .catch(error => {
                console.error('CKEditor initialization failed:', error);
                throw error;
            });
    },

    /**
     * Update word count display
     */
    updateWordCount: function(editor) {
        const content = editor.getData().replace(/<[^>]*>/g, '');
        const wordCount = content.trim() ? content.trim().split(/\s+/).length : 0;
        const charCount = content.length;
        
        // Update word count displays if they exist
        $('#word-count').text(wordCount);
        $('#char-count').text(charCount);
        $('#word-count-inline').text(wordCount + ' words');
        $('#char-count-inline').text(charCount + ' characters');
        
        // Calculate reading time (average 200 words per minute)
        const readingTime = Math.ceil(wordCount / 200);
        $('#reading-time').text(readingTime + ' min');
        
        // Count paragraphs
        const paragraphCount = content.split(/\n\s*\n/).length;
        $('#paragraph-count').text(paragraphCount);
    },

    /**
     * Get editor content
     */
    getContent: function() {
        return window.ckeditorInstance ? window.ckeditorInstance.getData() : '';
    },

    /**
     * Set editor content
     */
    setContent: function(content) {
        if (window.ckeditorInstance) {
            window.ckeditorInstance.setData(content);
        }
    },

    /**
     * Destroy editor instance
     */
    destroy: function() {
        if (window.ckeditorInstance) {
            window.ckeditorInstance.destroy();
            window.ckeditorInstance = null;
        }
    }
};

// Auto-initialize CKEditor when DOM is ready
$(document).ready(function() {
    // Initialize any existing CKEditor textareas
    $('.rich-text-editor[data-editor="ckeditor"]').each(function() {
        CMS.CKEditor.init('#' + this.id);
    });
});