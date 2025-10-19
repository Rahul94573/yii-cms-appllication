<?php
/** @var yii\web\View $this */

use yii\helpers\Url;
?>

<!-- File Manager Modal for TinyMCE Integration -->
<div class="modal fade" id="fileManagerModal" tabindex="-1" aria-labelledby="fileManagerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fileManagerModalLabel">
                    <i class="fas fa-folder-open me-2"></i>
                    Select File
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0">
                    <!-- File Browser -->
                    <div class="col-md-8 border-end">
                        <div class="p-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Browse Files</h6>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" id="fm-grid-view">
                                        <i class="fas fa-th"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary active" id="fm-list-view">
                                        <i class="fas fa-list"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Search and Filter -->
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <input type="text" class="form-control form-control-sm" id="fm-search" placeholder="Search files...">
                                </div>
                                <div class="col-md-4">
                                    <select class="form-select form-select-sm" id="fm-filter">
                                        <option value="">All Files</option>
                                        <option value="image">Images</option>
                                        <option value="document">Documents</option>
                                        <option value="video">Videos</option>
                                        <option value="audio">Audio</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- File List -->
                            <div id="fm-file-list" style="height: 400px; overflow-y: auto;">
                                <div class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="text-muted mt-2">Loading files...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- File Preview and Upload -->
                    <div class="col-md-4">
                        <div class="p-3">
                            <!-- Upload Area -->
                            <div class="mb-4">
                                <h6 class="mb-3">Upload New File</h6>
                                <div class="file-upload-mini" id="fm-upload-area">
                                    <div class="text-center p-3 border border-dashed rounded">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                        <p class="small text-muted mb-2">Drag & drop or click to upload</p>
                                        <input type="file" id="fm-file-input" class="d-none" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.txt">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('fm-file-input').click()">
                                            Browse
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- File Preview -->
                            <div id="fm-preview-area">
                                <h6 class="mb-3">File Preview</h6>
                                <div class="text-center py-4">
                                    <i class="fas fa-file fa-3x text-muted mb-3"></i>
                                    <p class="text-muted small">Select a file to preview</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="fm-select-file" disabled>
                    <i class="fas fa-check me-2"></i>Select File
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.file-upload-mini {
    cursor: pointer;
}

.file-upload-mini:hover .border-dashed {
    border-color: #0d6efd !important;
    background-color: rgba(13, 110, 253, 0.05);
}

.fm-file-item {
    cursor: pointer;
    transition: all 0.2s ease;
}

.fm-file-item:hover {
    background-color: #f8f9fa;
}

.fm-file-item.selected {
    background-color: #e3f2fd;
    border-color: #2196f3;
}

.fm-file-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 0.25rem;
}

.fm-file-icon {
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f8f9fa;
    border-radius: 0.25rem;
    font-size: 1.5rem;
}

.fm-preview-image {
    max-width: 100%;
    max-height: 200px;
    border-radius: 0.25rem;
}
</style>

<script>
// File Manager Modal JavaScript
$(document).ready(function() {
    let selectedFile = null;
    let fileManagerCallback = null;
    
    // Initialize file manager modal
    $('#fileManagerModal').on('show.bs.modal', function(e) {
        loadFileList();
    });
    
    // Load file list
    function loadFileList() {
        $.get('<?= Url::to(['/file/browse']) ?>', function(data) {
            $('#fm-file-list').html(data);
            bindFileEvents();
        }).fail(function() {
            $('#fm-file-list').html('<div class="text-center py-4"><p class="text-danger">Failed to load files</p></div>');
        });
    }
    
    // Bind file selection events
    function bindFileEvents() {
        $('.fm-file-item').on('click', function() {
            $('.fm-file-item').removeClass('selected');
            $(this).addClass('selected');
            
            selectedFile = {
                id: $(this).data('file-id'),
                name: $(this).data('file-name'),
                url: $(this).data('file-url'),
                type: $(this).data('file-type')
            };
            
            updatePreview(selectedFile);
            $('#fm-select-file').prop('disabled', false);
        });
    }
    
    // Update preview area
    function updatePreview(file) {
        let previewHtml = '';
        
        if (file.type.startsWith('image/')) {
            previewHtml = `
                <img src="${file.url}" class="fm-preview-image mb-2" alt="${file.name}">
                <p class="small text-muted mb-1">${file.name}</p>
                <p class="small text-muted">${file.type}</p>
            `;
        } else {
            let icon = getFileIcon(file.type);
            previewHtml = `
                <div class="text-center">
                    <i class="${icon} fa-3x text-primary mb-3"></i>
                    <p class="small text-muted mb-1">${file.name}</p>
                    <p class="small text-muted">${file.type}</p>
                </div>
            `;
        }
        
        $('#fm-preview-area').html('<h6 class="mb-3">File Preview</h6>' + previewHtml);
    }
    
    // Get file icon
    function getFileIcon(mimeType) {
        if (mimeType.startsWith('image/')) return 'fas fa-image';
        if (mimeType.startsWith('video/')) return 'fas fa-video';
        if (mimeType.startsWith('audio/')) return 'fas fa-music';
        if (mimeType === 'application/pdf') return 'fas fa-file-pdf';
        if (mimeType.includes('word')) return 'fas fa-file-word';
        if (mimeType.includes('excel')) return 'fas fa-file-excel';
        return 'fas fa-file';
    }
    
    // Select file button
    $('#fm-select-file').on('click', function() {
        if (selectedFile && fileManagerCallback) {
            fileManagerCallback(selectedFile.url, {
                title: selectedFile.name,
                alt: selectedFile.name
            });
        }
        $('#fileManagerModal').modal('hide');
    });
    
    // File upload
    $('#fm-file-input').on('change', function() {
        let file = this.files[0];
        if (file) {
            uploadFile(file);
        }
    });
    
    // Upload file
    function uploadFile(file) {
        let formData = new FormData();
        formData.append('file', file);
        
        $.ajax({
            url: '<?= Url::to(['/file/upload-single']) ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    loadFileList(); // Reload file list
                    // Auto-select the uploaded file
                    setTimeout(function() {
                        $(`.fm-file-item[data-file-id="${response.file.id}"]`).click();
                    }, 500);
                } else {
                    alert('Upload failed: ' + response.message);
                }
            },
            error: function() {
                alert('Upload failed. Please try again.');
            }
        });
    }
    
    // Search functionality
    $('#fm-search').on('input', function() {
        let searchTerm = $(this).val().toLowerCase();
        $('.fm-file-item').each(function() {
            let fileName = $(this).data('file-name').toLowerCase();
            if (fileName.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Filter functionality
    $('#fm-filter').on('change', function() {
        let filterType = $(this).val();
        $('.fm-file-item').each(function() {
            if (filterType === '') {
                $(this).show();
            } else {
                let fileType = $(this).data('file-type');
                let type = fileType.split('/')[0];
                if (type === filterType || (filterType === 'document' && type === 'application')) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            }
        });
    });
    
    // Expose function for TinyMCE
    window.openFileManager = function(callback) {
        fileManagerCallback = callback;
        selectedFile = null;
        $('#fm-select-file').prop('disabled', true);
        $('#fm-preview-area').html('<h6 class="mb-3">File Preview</h6><div class="text-center py-4"><i class="fas fa-file fa-3x text-muted mb-3"></i><p class="text-muted small">Select a file to preview</p></div>');
        $('#fileManagerModal').modal('show');
    };
});
</script>