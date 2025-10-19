$(document).ready(function() {
    // Check if TinyMCE is loaded
    if (typeof tinymce === 'undefined') {
        console.warn('TinyMCE is not loaded. Rich text editing will not be available.');
        return;
    }
    
    // TinyMCE initialization for CMS content editing
    tinymce.init({
        selector: '.rich-text-editor',
        height: 400,
        menubar: false,
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'media', 'table', 'help', 'wordcount'
        ],
        toolbar: 'undo redo | blocks | ' +
            'bold italic forecolor | alignleft aligncenter ' +
            'alignright alignjustify | bullist numlist outdent indent | ' +
            'removeformat | help | link image media | code preview fullscreen',
        content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
        
        // File picker integration for media
        file_picker_callback: function(callback, value, meta) {
            if (meta.filetype === 'image') {
                // Open file manager modal for image selection
                openFileManager('image', callback);
            } else if (meta.filetype === 'media') {
                // Open file manager modal for media selection
                openFileManager('media', callback);
            } else {
                // Open file manager modal for any file
                openFileManager('file', callback);
            }
        },
        
        // Image upload handler
        images_upload_handler: function(blobInfo, success, failure) {
            var xhr, formData;
            xhr = new XMLHttpRequest();
            xhr.withCredentials = false;
            xhr.open('POST', 'file/upload-ajax');
            
            xhr.onload = function() {
                var json;
                if (xhr.status !== 200) {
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
            
            formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());
            formData.append('_csrf', $('meta[name=csrf-token]').attr('content'));
            xhr.send(formData);
        },
        
        // Auto-save functionality
        setup: function(editor) {
            var timeout;
            editor.on('keyup', function() {
                clearTimeout(timeout);
                timeout = setTimeout(function() {
                    autoSaveContent();
                }, 3000); // Auto-save after 3 seconds of inactivity
            });
        },
        
        // Paste handling
        paste_data_images: true,
        paste_as_text: false,
        
        // Link handling
        link_assume_external_targets: true,
        link_context_toolbar: true,
        
        // Table settings
        table_default_attributes: {
            class: 'table table-striped'
        },
        
        // Content filtering
        valid_elements: '*[*]',
        extended_valid_elements: 'script[src|async|defer|type|charset]'
    });
});

// File manager integration function
function openFileManager(type, callback) {
    // Open file manager modal
    $('#fileManagerModal').modal('show');
    
    // Store callback for when file is selected
    window.tinymceCallback = callback;
    window.tinymceFileType = type;
    
    // Load file manager content
    loadFileManager(type);
}

// Auto-save functionality
function autoSaveContent() {
    var form = $('#content-form');
    if (form.length) {
        var formData = form.serialize();
        formData += '&auto_save=1';
        
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showAutoSaveIndicator('saved');
                }
            },
            error: function() {
                showAutoSaveIndicator('error');
            }
        });
    }
}

// Auto-save indicator
function showAutoSaveIndicator(status) {
    var indicator = $('#auto-save-indicator');
    if (indicator.length === 0) {
        $('body').append('<div id="auto-save-indicator" class="position-fixed" style="top: 20px; right: 20px; z-index: 9999;"></div>');
        indicator = $('#auto-save-indicator');
    }
    
    var message = '';
    var className = '';
    
    switch (status) {
        case 'saved':
            message = '<i class="fas fa-check"></i> Auto-saved';
            className = 'alert alert-success';
            break;
        case 'saving':
            message = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            className = 'alert alert-info';
            break;
        case 'error':
            message = '<i class="fas fa-exclamation-triangle"></i> Save failed';
            className = 'alert alert-danger';
            break;
    }
    
    indicator.html('<div class="' + className + ' alert-dismissible fade show">' + message + '</div>');
    
    // Auto-hide after 3 seconds
    setTimeout(function() {
        indicator.fadeOut();
    }, 3000);
}

// Load file manager content
function loadFileManager(type) {
    var url = 'file/browse';
    if (type) {
        url += '?type=' + type;
    }
    
    $.get(url, function(data) {
        $('#fileManagerContent').html(data);
    });
}

// Handle file selection from file manager
function selectFile(fileUrl, fileName) {
    if (window.tinymceCallback) {
        window.tinymceCallback(fileUrl, {alt: fileName});
        window.tinymceCallback = null;
        window.tinymceFileType = null;
    }
    $('#fileManagerModal').modal('hide');
}