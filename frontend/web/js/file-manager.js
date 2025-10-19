/**
 * File Manager JavaScript
 * Handles file upload, preview, and management functionality
 */

$(document).ready(function() {
    // Initialize file manager
    initFileManager();
    
    // Initialize drag and drop
    initDragAndDrop();
    
    // Initialize file upload
    initFileUpload();
    
    // Initialize file preview
    initFilePreview();
    
    // Initialize view toggles
    initViewToggles();
});

/**
 * Initialize file manager functionality
 */
function initFileManager() {
    // Search functionality
    $('.search-input').on('input', function() {
        var searchTerm = $(this).val().toLowerCase();
        var target = $(this).data('search-target');
        
        $(target + ' .searchable-item').each(function() {
            var text = $(this).text().toLowerCase();
            if (text.indexOf(searchTerm) > -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // File type filter
    $('#file-type-filter').on('change', function() {
        var filterType = $(this).val();
        
        $('.searchable-item').each(function() {
            if (filterType === '') {
                $(this).show();
            } else {
                var mimeType = $(this).find('.badge').text();
                var type = mimeType.split('/')[0];
                
                if (type === filterType || (filterType === 'document' && type === 'application')) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            }
        });
    });
    
    // Select all checkbox
    $('.select-all-checkbox').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.file-grid input[type="checkbox"]').prop('checked', isChecked);
    });
}

/**
 * Initialize drag and drop functionality
 */
function initDragAndDrop() {
    var dropZone = $('#file-drop-zone');
    
    // Prevent default drag behaviors
    $(document).on('dragenter dragover drop', function(e) {
        e.preventDefault();
    });
    
    // Drop zone events
    dropZone.on('dragenter dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });
    
    dropZone.on('dragleave', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    });
    
    dropZone.on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        
        var files = e.originalEvent.dataTransfer.files;
        handleFileSelection(files);
    });
    
    // Click to browse
    dropZone.on('click', function() {
        $('#file-input').click();
    });
    
    // File input change
    $('#file-input').on('change', function() {
        var files = this.files;
        handleFileSelection(files);
    });
}

/**
 * Handle file selection
 */
function handleFileSelection(files) {
    if (files.length === 0) return;
    
    // Clear previous selections
    window.selectedFiles = [];
    $('#upload-list').empty();
    
    // Process each file
    for (var i = 0; i < files.length; i++) {
        var file = files[i];
        
        // Validate file
        if (!validateFile(file)) {
            continue;
        }
        
        window.selectedFiles.push(file);
        addFileToUploadList(file, i);
    }
    
    // Update UI
    if (window.selectedFiles.length > 0) {
        $('#upload-progress').removeClass('d-none');
        $('#start-upload').prop('disabled', false);
        updateUploadStats();
    }
}

/**
 * Validate file before upload
 */
function validateFile(file) {
    var maxSize = 10 * 1024 * 1024; // 10MB
    var allowedTypes = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'application/msword', 
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain', 'video/mp4', 'audio/mpeg'
    ];
    
    if (file.size > maxSize) {
        showAlert('File "' + file.name + '" is too large. Maximum size is 10MB.', 'danger');
        return false;
    }
    
    if (allowedTypes.indexOf(file.type) === -1) {
        showAlert('File type "' + file.type + '" is not allowed.', 'danger');
        return false;
    }
    
    return true;
}

/**
 * Add file to upload list
 */
function addFileToUploadList(file, index) {
    var fileIcon = getFileIcon(file.type);
    var fileSize = formatFileSize(file.size);
    
    var html = `
        <div class="file-upload-item border rounded p-3 mb-2" data-index="${index}">
            <div class="row align-items-center">
                <div class="col-auto">
                    <div class="file-icon text-primary">
                        <i class="${fileIcon}"></i>
                    </div>
                </div>
                <div class="col">
                    <div class="fw-bold">${file.name}</div>
                    <small class="text-muted">${fileSize}</small>
                </div>
                <div class="col-auto">
                    <div class="upload-progress-container d-none">
                        <div class="progress" style="width: 100px; height: 6px;">
                            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                        </div>
                        <small class="text-muted">0%</small>
                    </div>
                    <div class="upload-result d-none"></div>
                </div>
            </div>
        </div>
    `;
    
    $('#upload-list').append(html);
}

/**
 * Initialize file upload
 */
function initFileUpload() {
    $('#start-upload').on('click', function() {
        if (!window.selectedFiles || window.selectedFiles.length === 0) {
            return;
        }
        
        $(this).prop('disabled', true);
        uploadFiles();
    });
}

/**
 * Upload files
 */
function uploadFiles() {
    var files = window.selectedFiles;
    var totalFiles = files.length;
    var completedFiles = 0;
    var successCount = 0;
    
    // Show progress for all files
    $('.upload-progress-container').removeClass('d-none');
    
    // Upload each file
    files.forEach(function(file, index) {
        uploadSingleFile(file, index, function(success) {
            completedFiles++;
            if (success) successCount++;
            
            // Update overall progress
            var progress = Math.round((completedFiles / totalFiles) * 100);
            $('#overall-progress-bar').css('width', progress + '%');
            $('#overall-progress-text').text(progress + '%');
            
            // Check if all files are done
            if (completedFiles === totalFiles) {
                showUploadSummary(successCount, totalFiles);
            }
        });
    });
}

/**
 * Upload single file
 */
function uploadSingleFile(file, index, callback) {
    var formData = new FormData();
    formData.append('file', file);
    
    var fileItem = $(`.file-upload-item[data-index="${index}"]`);
    var progressBar = fileItem.find('.progress-bar');
    var progressText = fileItem.find('.upload-progress-container small');
    var resultDiv = fileItem.find('.upload-result');
    
    $.ajax({
        url: window.fileUploadUrl,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        xhr: function() {
            var xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    var percentComplete = Math.round((e.loaded / e.total) * 100);
                    progressBar.css('width', percentComplete + '%');
                    progressText.text(percentComplete + '%');
                }
            }, false);
            return xhr;
        },
        success: function(response) {
            if (response.success) {
                resultDiv.html('<div class="alert alert-success alert-sm mb-0"><i class="fas fa-check me-1"></i>Uploaded</div>');
                callback(true);
            } else {
                resultDiv.html('<div class="alert alert-danger alert-sm mb-0"><i class="fas fa-times me-1"></i>' + response.message + '</div>');
                callback(false);
            }
        },
        error: function() {
            resultDiv.html('<div class="alert alert-danger alert-sm mb-0"><i class="fas fa-times me-1"></i>Upload failed</div>');
            callback(false);
        },
        complete: function() {
            fileItem.find('.upload-progress-container').addClass('d-none');
            resultDiv.removeClass('d-none');
        }
    });
}

/**
 * Show upload summary
 */
function showUploadSummary(successCount, totalFiles) {
    var message = `${successCount} of ${totalFiles} files uploaded successfully.`;
    $('#summary-text').text(message);
    $('#upload-summary').removeClass('d-none');
    
    // Refresh page after a delay
    setTimeout(function() {
        location.reload();
    }, 2000);
}

/**
 * Initialize file preview
 */
function initFilePreview() {
    $(document).on('click', '.file-preview', function(e) {
        e.preventDefault();
        
        var fileUrl = $(this).data('file-url');
        var fileName = $(this).data('file-name');
        var fileType = $(this).data('file-type');
        
        showFilePreview(fileUrl, fileName, fileType);
    });
}

/**
 * Show file preview modal
 */
function showFilePreview(fileUrl, fileName, fileType) {
    $('#preview-title').text(fileName);
    $('#preview-download').attr('href', fileUrl);
    
    var content = '';
    
    if (fileType.startsWith('image/')) {
        content = `<img src="${fileUrl}" class="img-fluid" alt="${fileName}">`;
    } else if (fileType === 'application/pdf') {
        content = `<embed src="${fileUrl}" type="application/pdf" width="100%" height="600px">`;
    } else if (fileType.startsWith('video/')) {
        content = `<video controls class="w-100" style="max-height: 600px;">
                     <source src="${fileUrl}" type="${fileType}">
                     Your browser does not support the video tag.
                   </video>`;
    } else if (fileType.startsWith('audio/')) {
        content = `<audio controls class="w-100">
                     <source src="${fileUrl}" type="${fileType}">
                     Your browser does not support the audio tag.
                   </audio>`;
    } else {
        content = `<div class="text-center py-5">
                     <i class="fas fa-file fa-5x text-muted mb-3"></i>
                     <p class="text-muted">Preview not available for this file type.</p>
                     <a href="${fileUrl}" class="btn btn-primary" download>
                       <i class="fas fa-download me-2"></i>Download File
                     </a>
                   </div>`;
    }
    
    $('#preview-content').html(content);
    $('#previewModal').modal('show');
}

/**
 * Initialize view toggles
 */
function initViewToggles() {
    $('#toggle-grid-view').on('click', function(e) {
        e.preventDefault();
        $('#list-view').addClass('d-none');
        $('#grid-view').removeClass('d-none');
    });
    
    $('#toggle-list-view').on('click', function(e) {
        e.preventDefault();
        $('#grid-view').addClass('d-none');
        $('#list-view').removeClass('d-none');
    });
}

/**
 * Update upload statistics
 */
function updateUploadStats() {
    var fileCount = window.selectedFiles.length;
    var totalSize = 0;
    
    window.selectedFiles.forEach(function(file) {
        totalSize += file.size;
    });
    
    $('#upload-count').text(fileCount + ' files');
    $('#upload-size').text(formatFileSize(totalSize));
}

/**
 * Get file icon based on mime type
 */
function getFileIcon(mimeType) {
    if (mimeType.startsWith('image/')) {
        return 'fas fa-image';
    } else if (mimeType.startsWith('video/')) {
        return 'fas fa-video';
    } else if (mimeType.startsWith('audio/')) {
        return 'fas fa-music';
    } else if (mimeType === 'application/pdf') {
        return 'fas fa-file-pdf';
    } else if (mimeType.includes('word') || mimeType.includes('document')) {
        return 'fas fa-file-word';
    } else if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) {
        return 'fas fa-file-excel';
    } else if (mimeType === 'text/plain') {
        return 'fas fa-file-alt';
    } else {
        return 'fas fa-file';
    }
}

/**
 * Format file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    var k = 1024;
    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
    var i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Show alert message
 */
function showAlert(message, type) {
    var alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Add to top of page
    $('.file-index').prepend(alertHtml);
    
    // Auto dismiss after 5 seconds
    setTimeout(function() {
        $('.alert').alert('close');
    }, 5000);
}