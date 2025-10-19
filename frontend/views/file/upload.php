<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Upload Files';
$this->params['breadcrumbs'][] = ['label' => 'Files', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="file-upload">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-upload me-2 text-success"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Upload files to your media library</p>
        </div>
        <div>
            <?= Html::a('<i class="fas fa-arrow-left me-2"></i>Back to Files', ['index'], [
                'class' => 'btn btn-outline-secondary',
                'encode' => false
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-cloud-upload-alt me-2"></i>
                        File Upload
                    </h6>
                </div>
                <div class="card-body">
                    <div class="file-upload-area" id="main-drop-zone">
                        <div class="file-upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <h4>Drag & Drop Files Here</h4>
                        <p class="text-muted mb-4">or click to browse files from your computer</p>
                        
                        <input type="file" id="main-file-input" multiple class="d-none" 
                               accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.txt,.zip,.rar">
                        
                        <button type="button" class="btn btn-cms-primary btn-lg" onclick="document.getElementById('main-file-input').click()">
                            <i class="fas fa-folder-open me-2"></i>Browse Files
                        </button>
                        
                        <div class="mt-3">
                            <small class="text-muted">
                                Supported formats: Images (JPG, PNG, GIF, WebP), Videos (MP4, AVI, MOV), 
                                Audio (MP3, WAV), Documents (PDF, DOC, TXT), Archives (ZIP, RAR)
                            </small>
                        </div>
                    </div>
                    
                    <div id="selected-files" class="mt-4 d-none">
                        <h6>Selected Files</h6>
                        <div id="file-list" class="border rounded p-3 bg-light">
                            <!-- Selected files will appear here -->
                        </div>
                        
                        <div class="mt-3 d-flex justify-content-between align-items-center">
                            <div>
                                <button type="button" class="btn btn-outline-secondary" id="clear-files">
                                    <i class="fas fa-times me-2"></i>Clear All
                                </button>
                            </div>
                            <div>
                                <button type="button" class="btn btn-cms-primary btn-lg" id="start-main-upload">
                                    <i class="fas fa-upload me-2"></i>Upload Files
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div id="upload-progress-section" class="mt-4 d-none">
                        <h6>Upload Progress</h6>
                        <div class="progress mb-3" style="height: 20px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                 id="overall-progress" role="progressbar" style="width: 0%">
                                <span class="progress-text">0%</span>
                            </div>
                        </div>
                        <div id="individual-progress">
                            <!-- Individual file progress will appear here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Upload Guidelines
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Maximum file size: <strong>10 MB</strong>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Multiple files supported
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Drag & drop enabled
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Auto file type detection
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-check text-success me-2"></i>
                            Secure file validation
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="card cms-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-file-alt me-2"></i>
                        Supported Formats
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong class="text-success">Images</strong>
                        <div class="small text-muted">JPG, JPEG, PNG, GIF, WebP, SVG</div>
                    </div>
                    
                    <div class="mb-3">
                        <strong class="text-primary">Videos</strong>
                        <div class="small text-muted">MP4, AVI, MOV, WMV, FLV</div>
                    </div>
                    
                    <div class="mb-3">
                        <strong class="text-info">Audio</strong>
                        <div class="small text-muted">MP3, WAV, OGG, M4A</div>
                    </div>
                    
                    <div class="mb-3">
                        <strong class="text-warning">Documents</strong>
                        <div class="small text-muted">PDF, DOC, DOCX, TXT, RTF</div>
                    </div>
                    
                    <div class="mb-0">
                        <strong class="text-secondary">Archives</strong>
                        <div class="small text-muted">ZIP, RAR, 7Z</div>
                    </div>
                </div>
            </div>
            
            <div class="card cms-card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Storage Usage
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="cms-stats-number text-primary">0 MB</div>
                        <small class="text-muted">of 1 GB used</small>
                    </div>
                    
                    <div class="progress mb-3" style="height: 10px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: 0%"></div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="small fw-bold">0</div>
                            <small class="text-muted">Files</small>
                        </div>
                        <div class="col-6">
                            <div class="small fw-bold">1 GB</div>
                            <small class="text-muted">Available</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let selectedFiles = [];
    let uploadedCount = 0;
    
    // File upload drag and drop
    const dropZone = document.getElementById('main-drop-zone');
    const fileInput = document.getElementById('main-file-input');
    
    dropZone.addEventListener('click', () => fileInput.click());
    
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    });
    
    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('dragover');
    });
    
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });
    
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
    });
    
    function handleFiles(files) {
        const validFiles = Array.from(files).filter(file => {
            // Validate file size (10MB limit)
            if (file.size > 10 * 1024 * 1024) {
                CMS.showNotification(`File "${file.name}" is too large. Maximum size is 10MB.`, 'error');
                return false;
            }
            return true;
        });
        
        selectedFiles = [...selectedFiles, ...validFiles];
        displaySelectedFiles();
    }
    
    function displaySelectedFiles() {
        const fileList = $('#file-list');
        fileList.empty();
        
        if (selectedFiles.length > 0) {
            $('#selected-files').removeClass('d-none');
            
            selectedFiles.forEach((file, index) => {
                const fileItem = $(`
                    <div class="d-flex align-items-center mb-2 p-2 border rounded bg-white" data-file-index="${index}">
                        <div class="file-icon me-3">
                            ${getFileIcon(file)}
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">${file.name}</div>
                            <small class="text-muted">${formatFileSize(file.size)} • ${file.type || 'Unknown type'}</small>
                        </div>
                        <div class="ms-3">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-file" data-index="${index}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                `);
                fileList.append(fileItem);
            });
        } else {
            $('#selected-files').addClass('d-none');
        }
    }
    
    function getFileIcon(file) {
        const type = file.type.split('/')[0];
        switch (type) {
            case 'image':
                return '<i class="fas fa-file-image text-success"></i>';
            case 'video':
                return '<i class="fas fa-file-video text-primary"></i>';
            case 'audio':
                return '<i class="fas fa-file-audio text-info"></i>';
            case 'application':
                if (file.type === 'application/pdf') {
                    return '<i class="fas fa-file-pdf text-danger"></i>';
                }
                return '<i class="fas fa-file-alt text-warning"></i>';
            case 'text':
                return '<i class="fas fa-file-alt text-info"></i>';
            default:
                return '<i class="fas fa-file text-secondary"></i>';
        }
    }
    
    // Remove file from upload list
    $(document).on('click', '.remove-file', function() {
        const index = $(this).data('index');
        selectedFiles.splice(index, 1);
        displaySelectedFiles();
    });
    
    // Clear all files
    $('#clear-files').on('click', function() {
        selectedFiles = [];
        displaySelectedFiles();
    });
    
    // Start upload
    $('#start-main-upload').on('click', function() {
        if (selectedFiles.length === 0) return;
        
        uploadedCount = 0;
        $('#upload-progress-section').removeClass('d-none');
        $('#individual-progress').empty();
        
        // Create progress items for each file
        selectedFiles.forEach((file, index) => {
            const progressItem = $(`
                <div class="mb-2" data-file-index="${index}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold">${file.name}</small>
                        <small class="text-muted file-status">Waiting...</small>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar file-progress" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>
            `);
            $('#individual-progress').append(progressItem);
        });
        
        // Upload files one by one
        uploadNextFile(0);
    });
    
    function uploadNextFile(index) {
        if (index >= selectedFiles.length) {
            // All files uploaded
            CMS.showNotification('All files uploaded successfully!', 'success');
            setTimeout(() => {
                window.location.href = '<?= Url::to(['index']) ?>';
            }, 2000);
            return;
        }
        
        const file = selectedFiles[index];
        const formData = new FormData();
        formData.append('file', file);
        formData.append($('meta[name=csrf-param]').attr('content'), $('meta[name=csrf-token]').attr('content'));
        
        const progressItem = $(`[data-file-index="${index}"]`);
        const progressBar = progressItem.find('.file-progress');
        const statusText = progressItem.find('.file-status');
        
        statusText.text('Uploading...');
        
        $.ajax({
            url: '<?= Url::to(['upload-single']) ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        const percentComplete = (e.loaded / e.total) * 100;
                        progressBar.css('width', percentComplete + '%');
                    }
                });
                return xhr;
            },
            success: function(response) {
                progressBar.addClass('bg-success');
                statusText.text('Complete').addClass('text-success');
                uploadedCount++;
                
                // Update overall progress
                const overallPercent = (uploadedCount / selectedFiles.length) * 100;
                $('#overall-progress').css('width', overallPercent + '%');
                $('#overall-progress .progress-text').text(Math.round(overallPercent) + '%');
                
                // Upload next file
                setTimeout(() => uploadNextFile(index + 1), 500);
            },
            error: function() {
                progressBar.addClass('bg-danger');
                statusText.text('Failed').addClass('text-danger');
                CMS.showNotification(`Failed to upload ${file.name}`, 'error');
                
                // Continue with next file
                setTimeout(() => uploadNextFile(index + 1), 500);
            }
        });
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
});
</script>