/**
 * Multi-Tenant CMS JavaScript functionality
 */

// Initialize CMS functionality when document is ready
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert:not(.alert-permanent)').fadeOut('slow');
    }, 5000);

    // Confirm delete actions
    $('.btn-delete, .delete-link').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
            return false;
        }
    });

    // AJAX Form Submissions
    initializeAjaxForms();

    // Loading state for non-AJAX forms
    $('form:not(.ajax-form)').on('submit', function() {
        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"], input[type="submit"]');
        
        if (!$form.hasClass('no-loading')) {
            $submitBtn.prop('disabled', true);
            $submitBtn.html('<i class="fas fa-spinner fa-spin me-1"></i> Processing...');
        }
    });

    // Sidebar toggle for mobile
    $('.sidebar-toggle').on('click', function() {
        $('#sidebar-nav').toggleClass('show');
    });
    
    // Close sidebar when clicking outside on mobile
    $(document).on('click', function(e) {
        if ($(window).width() < 768) {
            if (!$(e.target).closest('.sidebar, .sidebar-toggle').length) {
                $('#sidebar-nav').removeClass('show');
            }
        }
    });

    // Auto-save functionality for forms with auto-save class
    var autoSaveTimeout;
    $('.auto-save input, .auto-save textarea, .auto-save select').on('input change', function() {
        clearTimeout(autoSaveTimeout);
        autoSaveTimeout = setTimeout(function() {
            autoSaveForm();
        }, 2000); // Auto-save after 2 seconds of inactivity
    });

    function autoSaveForm() {
        var $form = $('.auto-save');
        if ($form.length > 0) {
            var formData = $form.serialize();
            
            $.ajax({
                url: $form.data('auto-save-url') || $form.attr('action'),
                method: 'POST',
                data: formData + '&auto_save=1',
                success: function(response) {
                    showNotification('Draft saved automatically', 'success', 2000);
                },
                error: function() {
                    showNotification('Auto-save failed', 'warning', 3000);
                }
            });
        }
    }

    // Notification system
    function showNotification(message, type, duration) {
        type = type || 'info';
        duration = duration || 4000;
        
        var alertClass = 'alert-' + (type === 'error' ? 'danger' : type);
        var icon = getNotificationIcon(type);
        
        var $notification = $('<div class="alert ' + alertClass + ' alert-dismissible fade show position-fixed" style="top: 80px; right: 20px; z-index: 1050; min-width: 300px;">' +
            '<i class="' + icon + ' me-2"></i>' + message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
            '</div>');
        
        $('body').append($notification);
        
        setTimeout(function() {
            $notification.fadeOut('slow', function() {
                $(this).remove();
            });
        }, duration);
    }

    function getNotificationIcon(type) {
        switch(type) {
            case 'success': return 'fas fa-check-circle';
            case 'error': 
            case 'danger': return 'fas fa-exclamation-circle';
            case 'warning': return 'fas fa-exclamation-triangle';
            case 'info': 
            default: return 'fas fa-info-circle';
        }
    }

    // File upload drag and drop
    $('.file-upload-area').on('dragover dragenter', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('dragover');
    });

    $('.file-upload-area').on('dragleave dragend drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
    });

    // Search functionality
    $('.search-input').on('input', function() {
        var searchTerm = $(this).val().toLowerCase();
        var $searchTarget = $($(this).data('search-target'));
        
        if (searchTerm === '') {
            $searchTarget.find('.searchable-item').show();
        } else {
            $searchTarget.find('.searchable-item').each(function() {
                var itemText = $(this).text().toLowerCase();
                if (itemText.indexOf(searchTerm) === -1) {
                    $(this).hide();
                } else {
                    $(this).show();
                }
            });
        }
    });

    // Table row selection
    $('.table-selectable tbody tr').on('click', function(e) {
        if (!$(e.target).is('a, button, input, .btn')) {
            $(this).toggleClass('table-active');
            var checkbox = $(this).find('input[type="checkbox"]');
            if (checkbox.length) {
                checkbox.prop('checked', !checkbox.prop('checked'));
            }
        }
    });

    // Select all checkbox functionality
    $('.select-all-checkbox').on('change', function() {
        var isChecked = $(this).prop('checked');
        var targetTable = $(this).closest('table');
        targetTable.find('tbody input[type="checkbox"]').prop('checked', isChecked);
        targetTable.find('tbody tr').toggleClass('table-active', isChecked);
    });

    // Bulk actions
    $('.bulk-action-btn').on('click', function() {
        var $table = $($(this).data('target-table'));
        var selectedIds = [];
        
        $table.find('tbody input[type="checkbox"]:checked').each(function() {
            selectedIds.push($(this).val());
        });
        
        if (selectedIds.length === 0) {
            alert('Please select at least one item.');
            return false;
        }
        
        var action = $(this).data('action');
        if (action === 'delete' && !confirm('Are you sure you want to delete the selected items?')) {
            return false;
        }
        
        // Add selected IDs to a hidden form and submit
        var $form = $('<form method="post" action="' + $(this).data('action-url') + '">');
        $form.append('<input type="hidden" name="action" value="' + action + '">');
        
        selectedIds.forEach(function(id) {
            $form.append('<input type="hidden" name="ids[]" value="' + id + '">');
        });
        
        // Add CSRF token
        $form.append($('meta[name=csrf-token]').length ? 
            '<input type="hidden" name="' + $('meta[name=csrf-param]').attr('content') + '" value="' + $('meta[name=csrf-token]').attr('content') + '">' : '');
        
        $('body').append($form);
        $form.submit();
    });

    // Initialize AJAX forms
    function initializeAjaxForms() {
        // Convert forms with ajax-form class to AJAX submissions
        $(document).on('submit', '.ajax-form', function(e) {
            e.preventDefault();
            handleAjaxFormSubmission($(this));
        });

        // Auto-convert forms based on data attributes
        $('form[data-ajax="true"]').addClass('ajax-form');
        
        // Enable AJAX for specific form types
        $('#content-form, #user-form, #file-form').addClass('ajax-form');
    }

    function handleAjaxFormSubmission($form) {
        var $submitBtn = $form.find('button[type="submit"], input[type="submit"]');
        var originalBtnText = $submitBtn.html();
        var formData = new FormData($form[0]);
        
        // Show loading state
        $submitBtn.prop('disabled', true);
        $submitBtn.html('<i class="fas fa-spinner fa-spin me-1"></i> Processing...');
        
        // Clear previous validation errors
        clearFormErrors($form);
        
        // Handle TinyMCE content if present
        if (typeof tinymce !== 'undefined') {
            tinymce.triggerSave();
        }
        
        $.ajax({
            url: $form.attr('action') || window.location.href,
            type: $form.attr('method') || 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                handleAjaxFormSuccess(response, $form, $submitBtn, originalBtnText);
            },
            error: function(xhr) {
                handleAjaxFormError(xhr, $form, $submitBtn, originalBtnText);
            }
        });
    }

    function handleAjaxFormSuccess(response, $form, $submitBtn, originalBtnText) {
        // Restore button state
        $submitBtn.prop('disabled', false);
        $submitBtn.html(originalBtnText);
        
        if (response.success) {
            // Show success message
            CMS.showNotification(response.message || 'Operation completed successfully', 'success');
            
            // Handle different success actions
            if (response.redirect) {
                setTimeout(function() {
                    window.location.href = response.redirect;
                }, 1500);
            } else if (response.reload) {
                setTimeout(function() {
                    window.location.reload();
                }, 1500);
            } else if (response.update) {
                // Update specific elements on the page
                $.each(response.update, function(selector, content) {
                    $(selector).html(content);
                });
            }
            
            // Trigger custom success event
            $form.trigger('ajaxFormSuccess', [response]);
        } else {
            // Handle server-side validation errors
            if (response.errors) {
                displayFormErrors($form, response.errors);
            }
            CMS.showNotification(response.message || 'Please correct the errors below', 'error');
        }
    }

    function handleAjaxFormError(xhr, $form, $submitBtn, originalBtnText) {
        // Restore button state
        $submitBtn.prop('disabled', false);
        $submitBtn.html(originalBtnText);
        
        var errorMessage = 'An error occurred. Please try again.';
        
        if (xhr.status === 422) {
            // Validation errors
            try {
                var response = JSON.parse(xhr.responseText);
                if (response.errors) {
                    displayFormErrors($form, response.errors);
                    errorMessage = response.message || 'Please correct the validation errors';
                }
            } catch (e) {
                console.error('Error parsing validation response:', e);
            }
        } else if (xhr.status === 403) {
            errorMessage = 'You do not have permission to perform this action';
        } else if (xhr.status === 404) {
            errorMessage = 'The requested resource was not found';
        } else if (xhr.status >= 500) {
            errorMessage = 'Server error. Please try again later';
        }
        
        CMS.showNotification(errorMessage, 'error');
        
        // Trigger custom error event
        $form.trigger('ajaxFormError', [xhr]);
    }

    function displayFormErrors($form, errors) {
        $.each(errors, function(field, messages) {
            var $field = $form.find('[name="' + field + '"]');
            if ($field.length) {
                var $fieldGroup = $field.closest('.form-group, .mb-3, .field');
                
                // Add error class
                $field.addClass('is-invalid');
                $fieldGroup.addClass('has-error');
                
                // Create error message
                var errorHtml = '<div class="invalid-feedback d-block">';
                if (Array.isArray(messages)) {
                    errorHtml += messages.join('<br>');
                } else {
                    errorHtml += messages;
                }
                errorHtml += '</div>';
                
                // Remove existing error messages
                $fieldGroup.find('.invalid-feedback').remove();
                
                // Add new error message
                $field.after(errorHtml);
            }
        });
    }

    function clearFormErrors($form) {
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.has-error').removeClass('has-error');
        $form.find('.invalid-feedback').remove();
    }

    // Client-side validation
    function initializeClientValidation() {
        // Real-time validation for required fields
        $(document).on('blur', '.ajax-form input[required], .ajax-form textarea[required], .ajax-form select[required]', function() {
            validateField($(this));
        });
        
        // Email validation
        $(document).on('blur', '.ajax-form input[type="email"]', function() {
            validateEmail($(this));
        });
        
        // Password confirmation
        $(document).on('blur', '.ajax-form input[name*="password_repeat"], .ajax-form input[name*="password_confirmation"]', function() {
            validatePasswordConfirmation($(this));
        });
        
        // Custom validation rules
        $(document).on('blur', '.ajax-form input[data-validate]', function() {
            validateCustomRule($(this));
        });
    }

    function validateField($field) {
        var value = $field.val().trim();
        var isValid = true;
        var errorMessage = '';
        
        if ($field.prop('required') && !value) {
            isValid = false;
            errorMessage = 'This field is required';
        } else if ($field.attr('minlength') && value.length < parseInt($field.attr('minlength'))) {
            isValid = false;
            errorMessage = 'Minimum length is ' + $field.attr('minlength') + ' characters';
        } else if ($field.attr('maxlength') && value.length > parseInt($field.attr('maxlength'))) {
            isValid = false;
            errorMessage = 'Maximum length is ' + $field.attr('maxlength') + ' characters';
        }
        
        showFieldValidation($field, isValid, errorMessage);
        return isValid;
    }

    function validateEmail($field) {
        var email = $field.val().trim();
        var isValid = true;
        var errorMessage = '';
        
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            isValid = false;
            errorMessage = 'Please enter a valid email address';
        }
        
        showFieldValidation($field, isValid, errorMessage);
        return isValid;
    }

    function validatePasswordConfirmation($field) {
        var password = $field.val();
        var originalPasswordField = $field.closest('form').find('input[name*="password"]:not([name*="repeat"]):not([name*="confirmation"])').first();
        var originalPassword = originalPasswordField.val();
        
        var isValid = password === originalPassword;
        var errorMessage = isValid ? '' : 'Passwords do not match';
        
        showFieldValidation($field, isValid, errorMessage);
        return isValid;
    }

    function validateCustomRule($field) {
        var rule = $field.data('validate');
        var value = $field.val().trim();
        var isValid = true;
        var errorMessage = '';
        
        switch (rule) {
            case 'username':
                if (value && !/^[a-zA-Z0-9_-]+$/.test(value)) {
                    isValid = false;
                    errorMessage = 'Username can only contain letters, numbers, underscores, and hyphens';
                }
                break;
            case 'slug':
                if (value && !/^[a-z0-9-]+$/.test(value)) {
                    isValid = false;
                    errorMessage = 'Slug can only contain lowercase letters, numbers, and hyphens';
                }
                break;
        }
        
        showFieldValidation($field, isValid, errorMessage);
        return isValid;
    }

    function showFieldValidation($field, isValid, errorMessage) {
        var $fieldGroup = $field.closest('.form-group, .mb-3, .field');
        
        // Remove existing validation classes and messages
        $field.removeClass('is-valid is-invalid');
        $fieldGroup.find('.valid-feedback, .invalid-feedback').remove();
        
        if (isValid) {
            $field.addClass('is-valid');
            if ($field.val().trim()) {
                $field.after('<div class="valid-feedback">Looks good!</div>');
            }
        } else {
            $field.addClass('is-invalid');
            $field.after('<div class="invalid-feedback">' + errorMessage + '</div>');
        }
    }

    // Real-time content updates
    initializeRealTimeFeatures();

    // Initialize AJAX forms and client-side validation
    initializeAjaxForms();
    initializeClientValidation();

    // Real-time content update functions
    function initializeRealTimeFeatures() {
        // Auto-save functionality
        initializeAutoSave();
        
        // Live preview
        initializeLivePreview();
        
        // Collaborative editing notifications
        initializeCollaborativeEditing();
    }

    function initializeAutoSave() {
        var autoSaveTimeout;
        var autoSaveInterval = 30000; // 30 seconds
        var lastSavedData = '';
        
        // Auto-save on content change
        $(document).on('input change', '.auto-save input, .auto-save textarea, .auto-save select', function() {
            clearTimeout(autoSaveTimeout);
            autoSaveTimeout = setTimeout(function() {
                performAutoSave();
            }, 2000); // Auto-save after 2 seconds of inactivity
        });
        
        // Periodic auto-save
        setInterval(function() {
            if ($('.auto-save').length > 0) {
                performAutoSave();
            }
        }, autoSaveInterval);
        
        // Auto-save before page unload
        $(window).on('beforeunload', function() {
            if (hasUnsavedChanges()) {
                performAutoSave();
                return 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
        
        function performAutoSave() {
            var $form = $('.auto-save');
            if ($form.length === 0) return;
            
            // Save TinyMCE content first
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }
            
            var currentData = $form.serialize();
            if (currentData === lastSavedData) return; // No changes
            
            var autoSaveUrl = $form.data('auto-save-url') || $form.attr('action');
            if (!autoSaveUrl) return;
            
            // Show auto-save indicator
            showAutoSaveIndicator('saving');
            
            $.ajax({
                url: autoSaveUrl,
                method: 'POST',
                data: currentData + '&auto_save=1',
                dataType: 'json',
                success: function(response) {
                    lastSavedData = currentData;
                    showAutoSaveIndicator('saved');
                    
                    // Update form with any server-generated data
                    if (response.data) {
                        updateFormData($form, response.data);
                    }
                },
                error: function() {
                    showAutoSaveIndicator('error');
                }
            });
        }
        
        function hasUnsavedChanges() {
            var $form = $('.auto-save');
            if ($form.length === 0) return false;
            
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }
            
            return $form.serialize() !== lastSavedData;
        }
        
        function showAutoSaveIndicator(status) {
            var $indicator = $('#auto-save-indicator');
            if ($indicator.length === 0) {
                $indicator = $('<div id="auto-save-indicator" class="position-fixed" style="top: 100px; right: 20px; z-index: 1040;"></div>');
                $('body').append($indicator);
            }
            
            var icon, text, className;
            switch (status) {
                case 'saving':
                    icon = 'fas fa-spinner fa-spin';
                    text = 'Saving...';
                    className = 'alert alert-info';
                    break;
                case 'saved':
                    icon = 'fas fa-check';
                    text = 'Saved';
                    className = 'alert alert-success';
                    break;
                case 'error':
                    icon = 'fas fa-exclamation-triangle';
                    text = 'Save failed';
                    className = 'alert alert-warning';
                    break;
            }
            
            $indicator.html('<div class="' + className + ' alert-sm"><i class="' + icon + ' me-1"></i>' + text + '</div>');
            
            if (status !== 'saving') {
                setTimeout(function() {
                    $indicator.fadeOut();
                }, 2000);
            }
        }
        
        function updateFormData($form, data) {
            $.each(data, function(name, value) {
                var $field = $form.find('[name="' + name + '"]');
                if ($field.length && !$field.is(':focus')) {
                    $field.val(value);
                }
            });
        }
    }

    function initializeLivePreview() {
        var previewTimeout;
        var $previewContainer = $('#live-preview');
        
        if ($previewContainer.length === 0) return;
        
        // Update preview on content change
        $(document).on('input change', '#content-title, #content-body, #content-excerpt', function() {
            clearTimeout(previewTimeout);
            previewTimeout = setTimeout(function() {
                updateLivePreview();
            }, 1000);
        });
        
        // TinyMCE change event
        if (typeof tinymce !== 'undefined') {
            $(document).on('tinymce-change', function() {
                clearTimeout(previewTimeout);
                previewTimeout = setTimeout(function() {
                    updateLivePreview();
                }, 1000);
            });
        }
        
        function updateLivePreview() {
            var title = $('#content-title').val();
            var excerpt = $('#content-excerpt').val();
            var body = '';
            
            if (typeof tinymce !== 'undefined' && tinymce.get('content-body')) {
                body = tinymce.get('content-body').getContent();
            } else {
                body = $('#content-body').val();
            }
            
            var previewHtml = '<div class="preview-content">';
            if (title) {
                previewHtml += '<h1 class="preview-title">' + escapeHtml(title) + '</h1>';
            }
            if (excerpt) {
                previewHtml += '<p class="preview-excerpt text-muted">' + escapeHtml(excerpt) + '</p>';
            }
            if (body) {
                previewHtml += '<div class="preview-body">' + body + '</div>';
            }
            previewHtml += '</div>';
            
            $previewContainer.html(previewHtml);
        }
        
        function escapeHtml(text) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }
        
        // Initial preview update
        updateLivePreview();
    }

    function initializeCollaborativeEditing() {
        var collaborationCheckInterval = 10000; // 10 seconds
        var currentContentId = $('#content-form input[name="id"]').val();
        
        if (!currentContentId) return; // Only for existing content
        
        // Check for other editors periodically
        setInterval(function() {
            checkActiveEditors();
        }, collaborationCheckInterval);
        
        // Notify server that user is editing
        notifyEditingStatus(true);
        
        // Notify server when user stops editing
        $(window).on('beforeunload', function() {
            notifyEditingStatus(false);
        });
        
        function checkActiveEditors() {
            $.ajax({
                url: '/content/active-editors',
                method: 'GET',
                data: { id: currentContentId },
                dataType: 'json',
                success: function(response) {
                    if (response.editors && response.editors.length > 0) {
                        showActiveEditors(response.editors);
                    } else {
                        hideActiveEditors();
                    }
                }
            });
        }
        
        function notifyEditingStatus(isEditing) {
            $.ajax({
                url: '/content/editing-status',
                method: 'POST',
                data: { 
                    id: currentContentId, 
                    editing: isEditing ? 1 : 0 
                },
                dataType: 'json'
            });
        }
        
        function showActiveEditors(editors) {
            var $indicator = $('#active-editors-indicator');
            if ($indicator.length === 0) {
                $indicator = $('<div id="active-editors-indicator" class="alert alert-info alert-sm position-fixed" style="top: 140px; right: 20px; z-index: 1040; max-width: 300px;"></div>');
                $('body').append($indicator);
            }
            
            var editorNames = editors.map(function(editor) {
                return editor.username;
            }).join(', ');
            
            $indicator.html('<i class="fas fa-users me-2"></i><strong>Also editing:</strong> ' + editorNames);
            $indicator.show();
        }
        
        function hideActiveEditors() {
            $('#active-editors-indicator').hide();
        }
    }
});

// Global CMS object for additional functionality
window.CMS = {
    showNotification: function(message, type, duration) {
        // This function is available globally for use in other scripts
        type = type || 'info';
        duration = duration || 4000;
        
        var alertClass = 'alert-' + (type === 'error' ? 'danger' : type);
        var icon = this.getNotificationIcon(type);
        
        var $notification = $('<div class="alert ' + alertClass + ' alert-dismissible fade show position-fixed" style="top: 80px; right: 20px; z-index: 1050; min-width: 300px;">' +
            '<i class="' + icon + ' me-2"></i>' + message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
            '</div>');
        
        $('body').append($notification);
        
        setTimeout(function() {
            $notification.fadeOut('slow', function() {
                $(this).remove();
            });
        }, duration);
    },
    
    getNotificationIcon: function(type) {
        switch(type) {
            case 'success': return 'fas fa-check-circle';
            case 'error': 
            case 'danger': return 'fas fa-exclamation-circle';
            case 'warning': return 'fas fa-exclamation-triangle';
            case 'info': 
            default: return 'fas fa-info-circle';
        }
    },
    
    confirmAction: function(message, callback) {
        if (confirm(message || 'Are you sure?')) {
            if (typeof callback === 'function') {
                callback();
            }
            return true;
        }
        return false;
    },
    
    // AJAX form utilities
    submitForm: function(formSelector, options) {
        var $form = $(formSelector);
        if ($form.length) {
            options = options || {};
            
            // Add custom options to form data
            if (options.data) {
                $.each(options.data, function(key, value) {
                    $form.append('<input type="hidden" name="' + key + '" value="' + value + '">');
                });
            }
            
            // Trigger form submission
            $form.addClass('ajax-form').submit();
        }
    },
    
    validateForm: function(formSelector) {
        var $form = $(formSelector);
        var isValid = true;
        
        // Validate all required fields
        $form.find('input[required], textarea[required], select[required]').each(function() {
            if (!validateField($(this))) {
                isValid = false;
            }
        });
        
        // Validate email fields
        $form.find('input[type="email"]').each(function() {
            if (!validateEmail($(this))) {
                isValid = false;
            }
        });
        
        return isValid;
    },
    
    clearFormErrors: function(formSelector) {
        var $form = $(formSelector);
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.has-error').removeClass('has-error');
        $form.find('.invalid-feedback').remove();
    },
    
    setFormData: function(formSelector, data) {
        var $form = $(formSelector);
        $.each(data, function(name, value) {
            var $field = $form.find('[name="' + name + '"]');
            if ($field.length) {
                if ($field.is(':checkbox') || $field.is(':radio')) {
                    $field.prop('checked', value);
                } else {
                    $field.val(value);
                }
            }
        });
    },
    
    getFormData: function(formSelector) {
        var $form = $(formSelector);
        var data = {};
        
        $form.find('input, textarea, select').each(function() {
            var $field = $(this);
            var name = $field.attr('name');
            
            if (name) {
                if ($field.is(':checkbox') || $field.is(':radio')) {
                    if ($field.is(':checked')) {
                        data[name] = $field.val();
                    }
                } else {
                    data[name] = $field.val();
                }
            }
        });
        
        return data;
    }
};